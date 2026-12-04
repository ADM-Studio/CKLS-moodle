<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_ckls\sync;

use local_ckls\api\v2_client;

/**
 * Re-imports one training course and all its sessions (full catalogue sync: training_catalog_sync).
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_sync {
    /** @var v2_client CKLS v2 API client. */
    private v2_client $client;

    /**
     * Constructor.
     *
     * @param v2_client|null $client
     */
    public function __construct(?v2_client $client = null) {
        $this->client = $client ?? new v2_client();
    }

    /**
     * Sync one training course and its sessions.
     *
     * @param int $coursecklsid
     * @return \stdClass
     */
    public function execute_for_course(int $coursecklsid): \stdClass {
        $importer = new \local_ckls\import\course_importer();
        $start = microtime(true);
        $result = $this->new_result();
        $result->course_ckls_id = $coursecklsid;

        try {
            $v2 = $this->client->get_training_course($coursecklsid);
            $guid = strtoupper($v2['uuid'] ?? '');
            if (empty($guid)) {
                throw new \local_ckls\exception\ckls_exception('Training course has no UUID.');
            }
            $localid = $importer->import_course($guid);
            $preview = $importer->preview($guid);
            $guids = array_column($preview['sessions'], 'guid');
            $sessionids = $importer->import_sessions($localid, $guids);
            $result->courses_synced = 1;
            $result->sessions_synced = count($sessionids);
            $result->success = true;
        } catch (\Throwable $e) {
            $result->error = $e->getMessage();
            throw $e;
        } finally {
            $this->write_log($result, $start);
        }

        return $result;
    }

    /**
     * Create an empty sync result.
     *
     * @return \stdClass
     */
    private function new_result(): \stdClass {
        return (object) [
            'success' => false,
            'courses_synced' => 0,
            'sessions_synced' => 0,
            'error' => null,
            'errors' => [],
        ];
    }

    /**
     * Write a sync log record.
     *
     * @param \stdClass $result
     * @param float $start
     * @return void
     */
    private function write_log(\stdClass $result, float $start): void {
        global $DB;
        $log = (object) [
            'success' => $result->success ? 1 : 0,
            'courses_synced' => $result->courses_synced,
            'sessions_synced' => $result->sessions_synced,
            'errormessage' => $result->error,
            'duration' => (int) round(microtime(true) - $start),
            'timecreated' => time(),
        ];
        $DB->insert_record('local_ckls_sync_log', $log);
        if ($result->success) {
            set_config('last_sync_at', time(), 'local_ckls');
            set_config('last_sync_courses', $result->courses_synced, 'local_ckls');
            set_config('last_sync_sessions', $result->sessions_synced, 'local_ckls');
        }
    }
}

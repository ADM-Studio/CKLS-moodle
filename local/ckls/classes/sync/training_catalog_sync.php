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

use local_ckls\api\endpoints;
use local_ckls\api\v2_client;
use local_ckls\import\course_importer;

/**
 * Full catalogue sync: every training course and session from the CKLS v2 list endpoints.
 *
 * Courses and sessions are read page by page (no per-item requests), so the catalogue is
 * complete after a few dozen requests. Session translations need one request per session;
 * they are fetched last, only for new or changed sessions, so an interrupted sync resumes
 * where it stopped.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class training_catalog_sync {
    /** @var int Items per v2 page (API maximum). */
    private const PAGE_SIZE = 100;

    /** @var int Translation lookups between progress updates. */
    private const LANGUAGE_PROGRESS_STEP = 10;

    /** @var v2_client CKLS v2 API client. */
    private v2_client $v2;

    /** @var course_importer Writes courses and sessions to the local library. */
    private course_importer $importer;

    /**
     * Constructor.
     *
     * @param v2_client|null $v2
     * @param course_importer|null $importer
     */
    public function __construct(?v2_client $v2 = null, ?course_importer $importer = null) {
        $this->v2 = $v2 ?? new v2_client();
        $this->importer = $importer ?? new course_importer(null, $this->v2);
    }

    /**
     * Import all training courses and sessions, then fetch pending session translations.
     *
     * @return \stdClass
     */
    public function execute(): \stdClass {
        global $USER;

        \core_php_time_limit::raise();
        $start = microtime(true);
        $result = (object) [
            'success' => false,
            'courses_synced' => 0,
            'sessions_synced' => 0,
            'error' => null,
            'errors' => [],
        ];

        sync_progress::start();
        try {
            $courses = $this->sync_courses((int) $USER->id, $result);
            $this->sync_sessions($courses, $result);
            $this->sync_languages();

            $result->success = empty($result->errors);
            if (!empty($result->errors)) {
                $result->error = implode('; ', array_slice($result->errors, 0, 3));
            }
        } catch (\Throwable $e) {
            $result->error = $e->getMessage();
            throw $e;
        } finally {
            sync_progress::finish();
            $this->write_log($result, $start);
        }

        return $result;
    }

    /**
     * Upsert every training course; mark the ones CKLS no longer returns as stale.
     *
     * @param int $userid
     * @param \stdClass $result
     * @return array<int, \stdClass> Local course records keyed by CKLS course id
     */
    private function sync_courses(int $userid, \stdClass $result): array {
        global $DB;

        $seen = [];
        $offset = 0;
        do {
            $page = $this->v2->get_page(endpoints::TRAINING_COURSE, $offset, self::PAGE_SIZE);
            if ($offset === 0) {
                sync_progress::set_phase(sync_progress::PHASE_COURSES, $page['count']);
            }
            foreach ($page['items'] as $item) {
                try {
                    $seen[] = $this->importer->upsert_course_from_v2($item, $userid);
                    $result->courses_synced++;
                } catch (\Throwable $e) {
                    $result->errors[] = ($item['uuid'] ?? '?') . ': ' . $e->getMessage();
                }
            }
            sync_progress::set_done($offset + count($page['items']));
            $offset += self::PAGE_SIZE;
        } while (count($page['items']) === self::PAGE_SIZE);

        $this->mark_stale('local_ckls_course', $seen);

        return $DB->get_records_select('local_ckls_course', 'stale = 0', null, '', '*');
    }

    /**
     * Upsert every session of a known course, storing the primary language only.
     *
     * @param array<int, \stdClass> $courses Local courses keyed by local id
     * @param \stdClass $result
     * @return void
     */
    private function sync_sessions(array $courses, \stdClass $result): void {
        $bycklsid = [];
        foreach ($courses as $course) {
            $bycklsid[(int) $course->ckls_id] = $course;
        }

        $seen = [];
        $offset = 0;
        do {
            $page = $this->v2->get_page(endpoints::TRAINING_SESSIONS, $offset, self::PAGE_SIZE);
            if ($offset === 0) {
                sync_progress::set_phase(sync_progress::PHASE_SESSIONS, $page['count']);
            }
            foreach ($page['items'] as $item) {
                $coursecklsid = endpoints::extract_course_id_from_session($item);
                if ($coursecklsid === null || !isset($bycklsid[$coursecklsid])) {
                    continue;
                }
                try {
                    $seen[] = $this->importer->upsert_session_from_v2($item, $bycklsid[$coursecklsid], false);
                    $result->sessions_synced++;
                } catch (\Throwable $e) {
                    $result->errors[] = ($item['uuid'] ?? '?') . ': ' . $e->getMessage();
                }
            }
            sync_progress::set_done($offset + count($page['items']));
            $offset += self::PAGE_SIZE;
        } while (count($page['items']) === self::PAGE_SIZE);

        $this->mark_stale('local_ckls_session', $seen);
    }

    /**
     * Fetch translations for sessions that are new or changed since their last lookup.
     *
     * @return void
     */
    private function sync_languages(): void {
        global $DB;

        $pending = $DB->get_records_select(
            'local_ckls_session',
            'stale = 0 AND languagessyncedat = 0',
            null,
            'id ASC',
            'id, ckls_id, languagecode'
        );
        sync_progress::set_phase(sync_progress::PHASE_LANGUAGES, count($pending));

        $done = 0;
        foreach ($pending as $session) {
            try {
                session_language_sync::sync_for_session(
                    (int) $session->id,
                    (int) $session->ckls_id,
                    ['id' => (int) $session->ckls_id, 'languageCode' => $session->languagecode],
                    $this->v2
                );
            } catch (\Throwable $e) {
                // The primary language is already stored; the session stays pending for the next sync.
                mtrace('CKLS session ' . $session->ckls_id . ' translations failed: ' . $e->getMessage());
            }
            $done++;
            if ($done % self::LANGUAGE_PROGRESS_STEP === 0 || $done === count($pending)) {
                sync_progress::set_done($done);
            }
        }
    }

    /**
     * Flag rows that were not returned by CKLS in this sync as stale (and un-flag the others).
     *
     * @param string $table
     * @param array<int, int> $seenids Local ids returned by this sync
     * @return void
     */
    private function mark_stale(string $table, array $seenids): void {
        global $DB;

        $DB->set_field($table, 'stale', 1, []);
        foreach (array_chunk(array_unique($seenids), 500) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk);
            $DB->set_field_select($table, 'stale', 0, "id $insql", $params);
        }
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
        $DB->insert_record('local_ckls_sync_log', (object) [
            'success' => $result->success ? 1 : 0,
            'courses_synced' => $result->courses_synced,
            'sessions_synced' => $result->sessions_synced,
            'errormessage' => $result->error,
            'duration' => (int) round(microtime(true) - $start),
            'timecreated' => time(),
        ]);
        if ($result->success) {
            set_config('last_sync_at', time(), 'local_ckls');
            set_config('last_sync_courses', $result->courses_synced, 'local_ckls');
            set_config('last_sync_sessions', $result->sessions_synced, 'local_ckls');
        }
    }
}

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

namespace local_ckls\api;

use local_ckls\exception\ckls_exception;

/**
 * Resolves CKLS v1 GUIDs to v2 numeric IDs, with caching.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class id_resolver {
    /** @var v2_client CKLS v2 API client. */
    private v2_client $v2;
    /** @var v1_client CKLS v1 API client. */
    private v1_client $v1;

    /**
     * Build a Moodle simple cache key (alphanumeric + underscore only).
     *
     * @param string $prefix
     * @param string $uuid
     * @return string
     */
    private function cache_key(string $prefix, string $uuid): string {
        $normalized = strtoupper(preg_replace('/[^A-Z0-9]/', '', $uuid));
        return $prefix . '_' . $normalized;
    }

    /**
     * Constructor.
     *
     * @param v2_client|null $v2
     * @param v1_client|null $v1
     */
    public function __construct(?v2_client $v2 = null, ?v1_client $v1 = null) {
        $this->v2 = $v2 ?? new v2_client();
        $this->v1 = $v1 ?? new v1_client();
    }

    /**
     * Resolve v2 numeric course ID from v1 training GUID.
     *
     * @param string $trainingguid
     * @return int
     */
    public function resolve_course_id(string $trainingguid): int {
        global $DB;

        $trainingguid = strtoupper($trainingguid);
        $cached = $DB->get_record('local_ckls_course', ['ckls_uuid' => $trainingguid], 'ckls_id');
        if ($cached) {
            return (int) $cached->ckls_id;
        }

        $cache = \cache::make('local_ckls', 'idmap');
        $key = $this->cache_key('course', $trainingguid);
        $id = $cache->get($key);
        if ($id !== false) {
            return (int) $id;
        }

        $sessions = $this->v1->get_training_sessions($trainingguid);
        foreach ($sessions as $session) {
            $guid = $session['guid'] ?? '';
            if (empty($guid)) {
                continue;
            }
            $v2session = $this->resolve_session_data($guid);
            if ($v2session !== null) {
                $courseid = endpoints::extract_course_id_from_session($v2session);
                if ($courseid !== null) {
                    $cache->set($key, $courseid);
                    return $courseid;
                }
            }
        }

        throw new ckls_exception('Could not resolve v2 course ID for training GUID: ' . $trainingguid);
    }

    /**
     * Resolve v2 numeric session ID from session UUID/GUID.
     *
     * @param string $sessionuuid
     * @return int
     */
    public function resolve_session_id(string $sessionuuid): int {
        global $DB;

        $sessionuuid = strtoupper($sessionuuid);
        $cached = $DB->get_record('local_ckls_session', ['ckls_uuid' => $sessionuuid], 'ckls_id');
        if ($cached) {
            return (int) $cached->ckls_id;
        }

        $data = $this->resolve_session_data($sessionuuid);
        if ($data === null) {
            throw new ckls_exception('Could not resolve v2 session ID for UUID: ' . $sessionuuid);
        }

        return (int) $data['id'];
    }

    /**
     * Resolve full v2 session payload by UUID.
     *
     * @param string $sessionuuid
     * @return array|null
     */
    public function resolve_session_data(string $sessionuuid): ?array {
        $sessionuuid = strtoupper($sessionuuid);

        $cache = \cache::make('local_ckls', 'idmap');
        $key = $this->cache_key('session', $sessionuuid);
        $cached = $cache->get($key);
        if ($cached !== false && is_array($cached)) {
            return $cached;
        }

        $found = $this->v2->find_session_by_uuid($sessionuuid);
        if ($found !== null) {
            $cache->set($key, $found);
        }
        return $found;
    }
}

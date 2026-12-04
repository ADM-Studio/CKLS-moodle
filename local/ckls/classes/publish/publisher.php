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

namespace local_ckls\publish;

/**
 * Records where CKLS sessions are published (global catalog or activities).
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class publisher {
    /**
     * Publish or unpublish sessions to the global catalog.
     *
     * @param array<int> $sessionids Local session ids
     * @param bool $publish True to publish, false to unpublish
     * @param int $userid Moodle user performing the action
     * @return void
     */
    public static function set_catalog_visibility(array $sessionids, bool $publish, int $userid): void {
        global $DB;

        $now = time();
        foreach ($sessionids as $sessionid) {
            $session = $DB->get_record('local_ckls_session', ['id' => $sessionid], '*', MUST_EXIST);
            $session->published_catalog = $publish ? 1 : 0;
            $session->visible = $publish ? 1 : 0;
            $session->timemodified = $now;
            $DB->update_record('local_ckls_session', $session);

            if ($publish) {
                self::record_publish($sessionid, 'catalog', 0, 0, $userid);
            } else {
                self::remove_publish($sessionid, 'catalog');
            }

            if ($publish && $session->courseid) {
                $course = $DB->get_record('local_ckls_course', ['id' => $session->courseid]);
                if ($course && !$course->visible) {
                    $course->visible = 1;
                    $course->timemodified = $now;
                    $DB->update_record('local_ckls_course', $course);
                }
            }
        }
    }

    /**
     * Record a mod activity publication.
     *
     * @param int $sessionid
     * @param int $moodlecourseid
     * @param int $cmid
     * @param int $userid
     * @return void
     */
    public static function publish_mod(int $sessionid, int $moodlecourseid, int $cmid, int $userid): void {
        self::record_publish($sessionid, 'mod', $moodlecourseid, $cmid, $userid);
    }

    /**
     * Remove mod publication when activity deleted.
     *
     * @param int $cmid
     * @return void
     */
    public static function unpublish_mod(int $cmid): void {
        global $DB;
        $DB->delete_records('local_ckls_session_publish', ['cmid' => $cmid, 'target' => 'mod']);
    }

    /**
     * Insert or update a publish record for a session and target.
     *
     * @param int $sessionid
     * @param string $target
     * @param int $moodlecourseid
     * @param int $cmid
     * @param int $userid
     * @return void
     */
    public static function record_publish(
        int $sessionid,
        string $target,
        int $moodlecourseid,
        int $cmid,
        int $userid
    ): void {
        global $DB;

        $existing = $DB->get_record('local_ckls_session_publish', [
            'sessionid' => $sessionid,
            'target' => $target,
        ]);

        $record = (object) [
            'sessionid' => $sessionid,
            'target' => $target,
            'moodlecourseid' => $moodlecourseid ?: null,
            'cmid' => $cmid ?: null,
            'publishedby' => $userid,
            'timecreated' => time(),
        ];

        if ($existing) {
            $record->id = $existing->id;
            $record->timecreated = $existing->timecreated;
            $DB->update_record('local_ckls_session_publish', $record);
        } else {
            $DB->insert_record('local_ckls_session_publish', $record);
        }
    }

    /**
     * Delete the publish record for a session and target.
     *
     * @param int $sessionid
     * @param string $target
     * @return void
     */
    public static function remove_publish(int $sessionid, string $target): void {
        global $DB;
        $DB->delete_records('local_ckls_session_publish', [
            'sessionid' => $sessionid,
            'target' => $target,
        ]);
    }

    /**
     * Check if session is published as a mod activity.
     *
     * @param int $sessionid
     * @param int|null $cmid
     * @return bool
     */
    public static function is_published_mod(int $sessionid, ?int $cmid = null): bool {
        global $DB;
        $conditions = ['sessionid' => $sessionid, 'target' => 'mod'];
        if ($cmid !== null) {
            $conditions['cmid'] = $cmid;
        }
        return $DB->record_exists('local_ckls_session_publish', $conditions);
    }
}

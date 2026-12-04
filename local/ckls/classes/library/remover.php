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

namespace local_ckls\library;

use local_ckls\exception\ckls_exception;
use local_ckls\publish\publisher;

/**
 * Safe removal of synced CKLS library content from Moodle.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class remover {
    /**
     * Remove stale mod publication rows and orphan activity instances.
     *
     * @return int
     */
    public static function purge_stale_mod_links(): int {
        global $DB;

        $purged = 0;

        if ($DB->get_manager()->table_exists('ckls')) {
            foreach ($DB->get_records('ckls') as $mod) {
                $cm = get_coursemodule_from_instance('ckls', $mod->id, $mod->course, false, IGNORE_MISSING);
                if (!$cm) {
                    $DB->delete_records('ckls', ['id' => $mod->id]);
                    $purged++;
                }
            }
        }

        $records = $DB->get_records('local_ckls_session_publish', ['target' => 'mod']);
        foreach ($records as $record) {
            if (!self::is_live_mod_publish_record($record)) {
                $DB->delete_records('local_ckls_session_publish', ['id' => $record->id]);
                $purged++;
            }
        }

        return $purged;
    }

    /**
     * Activities that use any of the given sessions.
     *
     * @param array<int> $sessionids
     * @return array<int, array>
     */
    public static function get_mod_activity_blockers(array $sessionids): array {
        global $DB;

        if (empty($sessionids)) {
            return [];
        }

        self::purge_stale_mod_links();

        $sessionids = array_values(array_unique(array_map('intval', $sessionids)));
        [$insql, $params] = $DB->get_in_or_equal($sessionids, SQL_PARAMS_NAMED);

        $blockers = [];

        if ($DB->get_manager()->table_exists('ckls')) {
            $mods = $DB->get_records_select('ckls', "ckls_sessionid $insql", $params);
            foreach ($mods as $mod) {
                $blocker = self::blocker_from_ckls_instance($mod);
                if ($blocker !== null) {
                    $blockers[] = $blocker;
                }
            }
        }

        return self::merge_blockers($blockers, self::get_publish_mod_blockers($sessionids));
    }

    /**
     * Ids of all local sessions used by a live mod_ckls activity (one pass, for listing).
     *
     * @return array<int, true> Keyed by local session id
     */
    public static function get_blocked_session_ids(): array {
        global $DB;

        self::purge_stale_mod_links();

        $blocked = [];
        $modulejoin = "JOIN {course_modules} cm ON %s
                       JOIN {modules} m ON m.id = cm.module AND m.name = :modname";
        if ($DB->get_manager()->table_exists('ckls')) {
            $ids = $DB->get_fieldset_sql(
                "SELECT DISTINCT c.ckls_sessionid
                   FROM {ckls} c
                   " . sprintf($modulejoin, 'cm.instance = c.id'),
                ['modname' => 'ckls']
            );
            foreach ($ids as $id) {
                $blocked[(int) $id] = true;
            }
        }
        $ids = $DB->get_fieldset_sql(
            "SELECT DISTINCT p.sessionid
               FROM {local_ckls_session_publish} p
               " . sprintf($modulejoin, 'cm.id = p.cmid') . "
              WHERE p.target = :target",
            ['modname' => 'ckls', 'target' => 'mod']
        );
        foreach ($ids as $id) {
            $blocked[(int) $id] = true;
        }
        return $blocked;
    }

    /**
     * Activities that use any session of a local course.
     *
     * @param int $localcourseid Local local_ckls_course id
     * @return array<int, array>
     */
    public static function get_course_blockers(int $localcourseid): array {
        global $DB;

        $sessions = $DB->get_records('local_ckls_session', ['courseid' => $localcourseid], '', 'id');
        $sessionids = array_map(fn($s) => (int) $s->id, $sessions);
        return self::get_mod_activity_blockers($sessionids);
    }

    /**
     * Whether a local course can be removed (no activity uses its sessions).
     *
     * @param int $localcourseid
     * @return bool
     */
    public static function can_remove_course(int $localcourseid): bool {
        return empty(self::get_course_blockers($localcourseid));
    }

    /**
     * Remove one imported course and all its sessions.
     *
     * @param int $localcourseid
     * @throws ckls_exception when mod activities block removal
     * @return void
     */
    public static function remove_course(int $localcourseid): void {
        global $DB;

        $course = $DB->get_record('local_ckls_course', ['id' => $localcourseid], 'id', MUST_EXIST);
        $blockers = self::get_course_blockers($localcourseid);
        if (!empty($blockers)) {
            throw new ckls_exception(self::format_blocker_message($blockers));
        }

        self::delete_course_records((int) $course->id);
    }

    /**
     * Remove library content course-by-course; skip courses still linked to live activities.
     *
     * @return array{
     *   removed_courses: int,
     *   removed_sessions: int,
     *   blockers: array<int, array>
     * }
     */
    public static function clear_library(): array {
        global $DB;

        self::purge_stale_mod_links();

        $courses = $DB->get_records('local_ckls_course', null, '', 'id');
        $allblockers = [];
        $removedcourses = 0;
        $removedsessions = 0;

        foreach ($courses as $course) {
            $blockers = self::get_course_blockers((int) $course->id);
            if (!empty($blockers)) {
                $allblockers = self::merge_blockers($allblockers, $blockers);
                continue;
            }

            $sessions = $DB->get_records('local_ckls_session', ['courseid' => $course->id], '', 'id');
            $removedsessions += count($sessions);
            self::delete_course_records((int) $course->id);
            $removedcourses++;
        }

        return [
            'removed_courses' => $removedcourses,
            'removed_sessions' => $removedsessions,
            'blockers' => self::blockers_for_api($allblockers),
        ];
    }

    /**
     * Format blockers for web service output.
     *
     * @param array<int, array> $blockers
     * @return array<int, array>
     */
    public static function blockers_for_api(array $blockers): array {
        $result = [];
        foreach ($blockers as $blocker) {
            $result[] = [
                'sessiontitle' => $blocker['sessiontitle'] ?? '',
                'activityname' => $blocker['activityname'] ?? '',
                'moodlecoursename' => $blocker['moodlecoursename'] ?? '',
                'cmid' => (int) ($blocker['cmid'] ?? 0),
                'editurl' => $blocker['editurl'] ?? '',
            ];
        }
        return $result;
    }

    /**
     * Whether a mod publish record still points to an existing activity.
     *
     * @param \stdClass $record local_ckls_session_publish row
     * @return bool
     */
    private static function is_live_mod_publish_record(\stdClass $record): bool {
        $cmid = (int) ($record->cmid ?? 0);
        if ($cmid <= 0) {
            return false;
        }
        $cm = get_coursemodule_from_id('ckls', $cmid, 0, false, IGNORE_MISSING);
        return $cm && $cm->modname === 'ckls';
    }

    /**
     * Build a blocker entry from a ckls activity instance.
     *
     * @param \stdClass $mod ckls activity instance
     * @return array<string, mixed>|null
     */
    private static function blocker_from_ckls_instance(\stdClass $mod): ?array {
        global $DB;

        $cm = get_coursemodule_from_instance('ckls', $mod->id, $mod->course, false, IGNORE_MISSING);
        if (!$cm) {
            return null;
        }

        $session = $DB->get_record('local_ckls_session', ['id' => $mod->ckls_sessionid], 'id, title', IGNORE_MISSING);
        $moodlecourse = $DB->get_record('course', ['id' => $mod->course], 'fullname', IGNORE_MISSING);

        return self::build_blocker(
            (int) $mod->ckls_sessionid,
            $session->title ?? '',
            $mod->name,
            $moodlecourse->fullname ?? '',
            (int) $cm->id
        );
    }

    /**
     * Blockers found through mod publish records.
     *
     * @param array<int> $sessionids
     * @return array<int, array>
     */
    private static function get_publish_mod_blockers(array $sessionids): array {
        global $DB;

        if (empty($sessionids)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($sessionids, SQL_PARAMS_NAMED);
        $params['target'] = 'mod';

        $records = $DB->get_records_select(
            'local_ckls_session_publish',
            "sessionid $insql AND target = :target",
            $params
        );

        $blockers = [];
        foreach ($records as $record) {
            if (!self::is_live_mod_publish_record($record)) {
                continue;
            }

            $cmid = (int) $record->cmid;
            $cm = get_coursemodule_from_id('ckls', $cmid, 0, false, MUST_EXIST);
            $session = $DB->get_record('local_ckls_session', ['id' => $record->sessionid], 'id, title', IGNORE_MISSING);
            $instance = $DB->get_record('ckls', ['id' => $cm->instance], 'name', IGNORE_MISSING);
            $moodlecourse = $DB->get_record('course', ['id' => $cm->course], 'fullname', IGNORE_MISSING);

            $blockers[] = self::build_blocker(
                (int) $record->sessionid,
                $session->title ?? '',
                $instance->name ?? '',
                $moodlecourse->fullname ?? '',
                $cmid
            );
        }

        return $blockers;
    }

    /**
     * Build one blocker entry.
     *
     * @param int $sessionid
     * @param string $sessiontitle
     * @param string $activityname
     * @param string $moodlecoursename
     * @param int $cmid
     * @return array<string, mixed>
     */
    private static function build_blocker(
        int $sessionid,
        string $sessiontitle,
        string $activityname,
        string $moodlecoursename,
        int $cmid
    ): array {
        $editurl = '';
        if ($cmid > 0) {
            $editurl = (new \moodle_url('/course/modedit.php', ['update' => $cmid]))->out(false);
        }

        return [
            'sessionid' => $sessionid,
            'sessiontitle' => $sessiontitle,
            'activityname' => $activityname,
            'moodlecoursename' => $moodlecoursename,
            'cmid' => $cmid,
            'editurl' => $editurl,
        ];
    }

    /**
     * Merge two blocker lists, removing duplicates.
     *
     * @param array<int, array> $existing
     * @param array<int, array> $additional
     * @return array<int, array>
     */
    private static function merge_blockers(array $existing, array $additional): array {
        $seen = [];
        $merged = [];

        foreach (array_merge($existing, $additional) as $blocker) {
            $key = ($blocker['sessionid'] ?? 0) . ':' . ($blocker['cmid'] ?? 0);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $merged[] = $blocker;
        }

        return $merged;
    }

    /**
     * Format blockers as a message listing the activities.
     *
     * @param array<int, array> $blockers
     * @return string
     */
    public static function format_blocker_message(array $blockers): string {
        $lines = [];
        foreach ($blockers as $blocker) {
            $lines[] = self::format_blocker_line($blocker);
        }
        return implode('; ', $lines);
    }

    /**
     * Format one blocker as a line of text.
     *
     * @param array<string, mixed> $blocker
     * @return string
     */
    private static function format_blocker_line(array $blocker): string {
        $label = $blocker['activityname'] ?: $blocker['sessiontitle'] ?: 'Session';
        $course = $blocker['moodlecoursename'] ?? '';
        return $course ? ($label . ' (' . $course . ')') : $label;
    }

    /**
     * Delete a local course with its sessions, languages and publish records.
     *
     * @param int $localcourseid
     * @return void
     */
    private static function delete_course_records(int $localcourseid): void {
        global $DB;

        $sessions = $DB->get_records('local_ckls_session', ['courseid' => $localcourseid], '', 'id');
        $sessionids = array_map(fn($s) => (int) $s->id, $sessions);

        if (!empty($sessionids)) {
            foreach ($sessionids as $sessionid) {
                publisher::remove_publish($sessionid, 'catalog');
                publisher::remove_publish($sessionid, 'mod');
            }

            [$insql, $params] = $DB->get_in_or_equal($sessionids, SQL_PARAMS_NAMED);
            $DB->delete_records_select('local_ckls_launch_log', "sessionid $insql", $params);
            $DB->delete_records_select('local_ckls_session_publish', "sessionid $insql", $params);
            $DB->delete_records_select('local_ckls_session_language', "sessionid $insql", $params);
            $DB->delete_records_select('local_ckls_session', "id $insql", $params);
        }

        $DB->delete_records('local_ckls_course', ['id' => $localcourseid]);
    }
}

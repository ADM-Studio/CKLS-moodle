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

namespace mod_ckls\sync;

/**
 * Keeps activity names in sync with CKLS training titles.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_name_sync {
    /**
     * Sync mod_ckls activity names from the linked CKLS training course title.
     *
     * @param int $localcourseid
     * @return void
     */
    public static function sync_for_local_course(int $localcourseid): void {
        global $DB;

        $course = $DB->get_record('local_ckls_course', ['id' => $localcourseid], 'id, title', IGNORE_MISSING);
        if (!$course || trim((string) $course->title) === '') {
            return;
        }

        $title = $course->title;
        $sql = "SELECT c.id, c.course
                  FROM {ckls} c
                  JOIN {local_ckls_session} s ON s.id = c.ckls_sessionid
                 WHERE s.courseid = :courseid";
        $instances = $DB->get_records_sql($sql, ['courseid' => $localcourseid]);
        if (empty($instances)) {
            return;
        }

        $moodlecourseids = [];
        foreach ($instances as $instance) {
            $DB->set_field('ckls', 'name', $title, ['id' => $instance->id]);
            $moodlecourseids[(int) $instance->course] = true;
        }

        foreach (array_keys($moodlecourseids) as $courseid) {
            rebuild_course_cache($courseid);
        }
    }
}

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

namespace mod_ckls;

/**
 * Event observers for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Record the publish location when a CKLS activity is created.
     *
     * @param \core\event\course_module_created $event
     * @return void
     */
    public static function course_module_created(\core\event\course_module_created $event): void {
        global $DB;

        if ($event->other['modulename'] !== 'ckls') {
            return;
        }

        $cm = $event->get_record_snapshot('course_modules', $event->objectid);
        if (!$cm) {
            return;
        }

        $instance = $DB->get_record('ckls', ['id' => $cm->instance], '*', IGNORE_MISSING);
        if (!$instance || empty($instance->ckls_sessionid)) {
            return;
        }

        \local_ckls\publish\publisher::publish_mod(
            (int) $instance->ckls_sessionid,
            (int) $cm->course,
            (int) $cm->id,
            (int) $event->userid
        );
    }
}

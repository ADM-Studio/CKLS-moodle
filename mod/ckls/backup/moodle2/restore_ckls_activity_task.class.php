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

/**
 * Restore task for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/ckls/backup/moodle2/restore_ckls_stepslib.php');

/**
 * Provides the steps to restore one CKLS activity.
 */
class restore_ckls_activity_task extends restore_activity_task {
    /**
     * No specific settings for this activity.
     *
     * @return void
     */
    protected function define_my_settings() {
    }

    /**
     * Define the restore structure step.
     *
     * @return void
     */
    protected function define_my_steps() {
        $this->add_step(new restore_ckls_activity_structure_step('ckls_structure', 'ckls.xml'));
    }

    /**
     * Contents that may contain encoded links.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [
            new restore_decode_content('ckls', ['intro'], 'ckls'),
        ];
    }

    /**
     * Rules to decode links encoded by the backup task.
     *
     * @return restore_decode_rule[]
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('CKLSVIEWBYID', '/mod/ckls/view.php?id=$1', 'course_module'),
            new restore_decode_rule('CKLSINDEX', '/mod/ckls/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Rules to restore legacy activity logs.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules() {
        return [
            new restore_log_rule('ckls', 'add', 'view.php?id={course_module}', '{ckls}'),
            new restore_log_rule('ckls', 'update', 'view.php?id={course_module}', '{ckls}'),
            new restore_log_rule('ckls', 'view', 'view.php?id={course_module}', '{ckls}'),
        ];
    }

    /**
     * Rules to restore legacy course-level logs.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules_for_course() {
        return [
            new restore_log_rule('ckls', 'view all', 'index.php?id={course}', null),
        ];
    }
}

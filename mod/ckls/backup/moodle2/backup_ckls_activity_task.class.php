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
 * Backup task for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/ckls/backup/moodle2/backup_ckls_stepslib.php');

/**
 * Provides the steps to back up one CKLS activity.
 */
class backup_ckls_activity_task extends backup_activity_task {
    /**
     * No specific settings for this activity.
     *
     * @return void
     */
    protected function define_my_settings() {
    }

    /**
     * Define the backup structure step.
     *
     * @return void
     */
    protected function define_my_steps() {
        $this->add_step(new backup_ckls_activity_structure_step('ckls_structure', 'ckls.xml'));
    }

    /**
     * Encode links to the activity so they can be restored on another site.
     *
     * @param string $content HTML content
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot, '/');

        $search = '/(' . $base . '\/mod\/ckls\/index.php\?id\=)([0-9]+)/';
        $content = preg_replace($search, '$@CKLSINDEX*$2@$', $content);

        $search = '/(' . $base . '\/mod\/ckls\/view.php\?id\=)([0-9]+)/';
        $content = preg_replace($search, '$@CKLSVIEWBYID*$2@$', $content);

        return $content;
    }
}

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
 * Restore steps for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores a CKLS activity and relinks it to the matching local_ckls session.
 */
class restore_ckls_activity_structure_step extends restore_activity_structure_step {
    /** @var int Local session id linked to the restored instance, 0 when not found. */
    protected $sessionid = 0;

    /**
     * Define the paths to process.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        $paths = [new restore_path_element('ckls', '/activity/ckls')];
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore the activity instance.
     *
     * @param array $data
     * @return void
     */
    protected function process_ckls($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->timemodified = time();

        $this->sessionid = $this->find_local_session($data);
        $data->ckls_sessionid = $this->sessionid;
        unset($data->session_ckls_uuid, $data->session_ckls_id);

        $newitemid = $DB->insert_record('ckls', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Find the local_ckls session matching the backed-up CKLS session.
     *
     * @param stdClass $data Backed-up activity data
     * @return int Local session id, or 0 when the session is not in this site's library
     */
    protected function find_local_session(stdClass $data): int {
        global $DB;

        if (!empty($data->session_ckls_uuid)) {
            $id = $DB->get_field('local_ckls_session', 'id', ['ckls_uuid' => $data->session_ckls_uuid], IGNORE_MULTIPLE);
            if ($id) {
                return (int) $id;
            }
        }
        if (!empty($data->session_ckls_id)) {
            $id = $DB->get_field('local_ckls_session', 'id', ['ckls_id' => (int) $data->session_ckls_id]);
            if ($id) {
                return (int) $id;
            }
        }

        $this->log(get_string('restore_sessionnotfound', 'ckls', format_string($data->name)), backup::LOG_WARNING);
        return 0;
    }

    /**
     * Restore intro files and record where the session is published.
     *
     * @return void
     */
    protected function after_execute() {
        $this->add_related_files('mod_ckls', 'intro', null);

        if ($this->sessionid) {
            \local_ckls\publish\publisher::publish_mod(
                $this->sessionid,
                (int) $this->get_courseid(),
                (int) $this->task->get_moduleid(),
                (int) $this->task->get_userid()
            );
        }
    }
}

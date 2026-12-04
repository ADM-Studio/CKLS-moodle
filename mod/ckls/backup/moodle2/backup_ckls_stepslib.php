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
 * Backup steps for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Defines the backup structure of a CKLS activity.
 *
 * The linked local_ckls session is identified by its CKLS UUID and ID, because
 * local session ids differ between sites.
 */
class backup_ckls_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the activity structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $ckls = new backup_nested_element('ckls', ['id'], [
            'name',
            'intro',
            'introformat',
            'ckls_sessionid',
            'displaystyle',
            'showoncoursepage',
            'openinnewtab',
            'trainingguid',
            'sessionguid',
            'timemodified',
            'session_ckls_uuid',
            'session_ckls_id',
        ]);

        $ckls->set_source_sql(
            'SELECT c.*, s.ckls_uuid AS session_ckls_uuid, s.ckls_id AS session_ckls_id
               FROM {ckls} c
          LEFT JOIN {local_ckls_session} s ON s.id = c.ckls_sessionid
              WHERE c.id = ?',
            [backup::VAR_ACTIVITYID]
        );

        $ckls->annotate_files('mod_ckls', 'intro', null);

        return $this->prepare_activity_structure($ckls);
    }
}

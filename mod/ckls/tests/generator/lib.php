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
 * Test data generator for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_ckls_generator extends testing_module_generator {
    /**
     * Create a CKLS activity linked to an existing published local_ckls session.
     *
     * @param array|stdClass|null $record Must include ckls_sessionid
     * @param array|null $options
     * @return stdClass Activity record with extra cmid field
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object) (array) $record;

        if (empty($record->ckls_sessionid)) {
            throw new coding_exception('ckls_sessionid is required to create a mod_ckls instance.');
        }

        return parent::create_instance($record, (array) $options);
    }
}

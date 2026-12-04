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
 * Upgrade steps for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade mod_ckls.
 *
 * @param int $oldversion Version being upgraded from
 * @return bool
 */
function xmldb_ckls_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2025060802) {
        $table = new xmldb_table('ckls');
        $field = new xmldb_field('displaystyle', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'ckls_sessionid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2025060802, 'mod', 'ckls');
    }

    if ($oldversion < 2025060803) {
        $table = new xmldb_table('ckls');
        $field = new xmldb_field('showoncoursepage', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'displaystyle');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $DB->execute('UPDATE {ckls} SET showoncoursepage = 1 WHERE showoncoursepage IS NULL OR showoncoursepage = 0');

        $sql = "SELECT c.id AS cklsid, lc.title
                  FROM {ckls} c
                  JOIN {local_ckls_session} ls ON ls.id = c.ckls_sessionid
                  JOIN {local_ckls_course} lc ON lc.id = ls.courseid";
        $rows = $DB->get_records_sql($sql);
        $courseids = [];
        foreach ($rows as $row) {
            if (!empty($row->title)) {
                $DB->set_field('ckls', 'name', $row->title, ['id' => $row->cklsid]);
            }
            $instance = $DB->get_record('ckls', ['id' => $row->cklsid], 'course', IGNORE_MISSING);
            if ($instance) {
                $courseids[(int) $instance->course] = true;
            }
        }
        foreach (array_keys($courseids) as $courseid) {
            rebuild_course_cache($courseid);
        }

        upgrade_plugin_savepoint(true, 2025060803, 'mod', 'ckls');
    }

    if ($oldversion < 2025060805) {
        $courseids = $DB->get_fieldset_sql('SELECT DISTINCT course FROM {ckls}');
        foreach ($courseids as $courseid) {
            rebuild_course_cache((int) $courseid);
        }

        upgrade_plugin_savepoint(true, 2025060805, 'mod', 'ckls');
    }

    if ($oldversion < 2025060806) {
        $courseids = $DB->get_fieldset_sql('SELECT DISTINCT course FROM {ckls}');
        foreach ($courseids as $courseid) {
            rebuild_course_cache((int) $courseid);
        }

        upgrade_plugin_savepoint(true, 2025060806, 'mod', 'ckls');
    }

    if ($oldversion < 2025060807) {
        $courseids = $DB->get_fieldset_sql('SELECT DISTINCT course FROM {ckls}');
        foreach ($courseids as $courseid) {
            rebuild_course_cache((int) $courseid);
        }

        upgrade_plugin_savepoint(true, 2025060807, 'mod', 'ckls');
    }

    if ($oldversion < 2025060808) {
        $courseids = $DB->get_fieldset_sql('SELECT DISTINCT course FROM {ckls}');
        foreach ($courseids as $courseid) {
            rebuild_course_cache((int) $courseid);
        }

        upgrade_plugin_savepoint(true, 2025060808, 'mod', 'ckls');
    }

    if ($oldversion < 2025061017) {
        $table = new xmldb_table('ckls');
        $field = new xmldb_field('openinnewtab', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'showoncoursepage');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2025061017, 'mod', 'ckls');
    }

    return true;
}

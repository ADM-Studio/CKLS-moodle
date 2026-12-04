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
 * Upgrade steps for local_ckls.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade local_ckls.
 *
 * @param int $oldversion Version being upgraded from
 * @return bool
 */
function xmldb_local_ckls_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2025060800) {
        $table = new xmldb_table('local_ckls_course');
        $field = new xmldb_field('referencecode', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'durationtext');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('importedat', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'syncedat');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('importedby', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'importedat');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('local_ckls_session');
        $field = new xmldb_field('published_catalog', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'visible');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('local_ckls_session_publish');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('sessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('target', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('moodlecourseid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('publishedby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('sessionid', XMLDB_KEY_FOREIGN, ['sessionid'], 'local_ckls_session', ['id']);
        $table->add_index('session_target', XMLDB_INDEX_NOTUNIQUE, ['sessionid', 'target']);
        $table->add_index('cmid', XMLDB_INDEX_NOTUNIQUE, ['cmid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_ckls_launch_log');
        $field = new xmldb_field('source', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'action');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Migrate visible -> published_catalog.
        $DB->execute('UPDATE {local_ckls_session} SET published_catalog = visible WHERE published_catalog = 0 AND visible = 1');
        $DB->execute('UPDATE {local_ckls_course} SET importedat = syncedat WHERE importedat IS NULL AND syncedat IS NOT NULL');

        $task = \core\task\manager::get_scheduled_task('\local_ckls\task\sync_courses');
        if ($task && !$task->get_disabled()) {
            $task->set_disabled(true);
            \core\task\manager::configure_scheduled_task($task);
        }

        upgrade_plugin_savepoint(true, 2025060800, 'local', 'ckls');
    }

    if ($oldversion < 2025060802) {
        global $CFG;
        require_once($CFG->dirroot . '/local/ckls/classes/output/course_card_formatter.php');

        $table = new xmldb_table('local_ckls_course');
        $field = new xmldb_field('descriptionexcerpt', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'description');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $courses = $DB->get_records('local_ckls_course', null, '', 'id, description');
        foreach ($courses as $course) {
            $excerpt = \local_ckls\output\course_card_formatter::compute_description_excerpt($course->description ?? null);
            $DB->set_field('local_ckls_course', 'descriptionexcerpt', $excerpt, ['id' => $course->id]);
        }

        upgrade_plugin_savepoint(true, 2025060802, 'local', 'ckls');
    }

    if ($oldversion < 2025061000) {
        $table = new xmldb_table('local_ckls_session_language');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('sessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('languagecode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('sessionid', XMLDB_KEY_FOREIGN, ['sessionid'], 'local_ckls_session', ['id']);
        $table->add_index('sessionid_languagecode', XMLDB_INDEX_UNIQUE, ['sessionid', 'languagecode']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $now = time();
        $sessions = $DB->get_records_select(
            'local_ckls_session',
            "languagecode IS NOT NULL AND languagecode <> ''",
            null,
            '',
            'id, languagecode'
        );
        foreach ($sessions as $session) {
            $exists = $DB->record_exists('local_ckls_session_language', [
                'sessionid' => $session->id,
                'languagecode' => $session->languagecode,
            ]);
            if (!$exists) {
                $DB->insert_record('local_ckls_session_language', (object) [
                    'sessionid' => $session->id,
                    'languagecode' => $session->languagecode,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
            }
        }

        upgrade_plugin_savepoint(true, 2025061000, 'local', 'ckls');
    }

    if ($oldversion < 2026120402) {
        $table = new xmldb_table('local_ckls_session');
        $field = new xmldb_field('languagessyncedat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'syncedat');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026120402, 'local', 'ckls');
    }

    return true;
}

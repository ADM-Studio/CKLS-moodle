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
 * List all CKLS activities in a course.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_course_login($course);

$PAGE->set_pagelayout('incourse');
$PAGE->set_url('/mod/ckls/index.php', ['id' => $id]);
$PAGE->set_title(format_string($course->fullname));
$PAGE->set_heading(format_string($course->fullname));

$event = \mod_ckls\event\course_module_instance_list_viewed::create([
    'context' => context_course::instance($course->id),
]);
$event->add_record_snapshot('course', $course);
$event->trigger();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'ckls'));

if (!$instances = get_all_instances_in_course('ckls', $course)) {
    notice(get_string('noactivities', 'ckls'), new moodle_url('/course/view.php', ['id' => $course->id]));
}

$table = new html_table();
$table->head = [get_string('name'), get_string('session_status', 'local_ckls')];
$table->data = [];

foreach ($instances as $instance) {
    $session = $DB->get_record('local_ckls_session', ['id' => $instance->ckls_sessionid], 'status', IGNORE_MISSING);
    $table->data[] = [
        html_writer::link(
            new moodle_url('/mod/ckls/view.php', ['id' => $instance->coursemodule]),
            format_string($instance->name)
        ),
        s($session->status ?? ''),
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();

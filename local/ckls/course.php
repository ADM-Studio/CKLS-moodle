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
 * Training catalogue page for one CKLS course and its sessions.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/ckls/lib.php');

require_login();
require_capability('local/ckls:viewcatalog', context_system::instance());

$id = required_param('id', PARAM_INT);

global $DB;
$course = $DB->get_record_sql(
    "SELECT c.* FROM {local_ckls_course} c
      JOIN {local_ckls_session} s ON s.courseid = c.id
     WHERE c.id = :id AND c.stale = 0 AND s.published_catalog = 1",
    ['id' => $id],
    MUST_EXIST
);

$PAGE->set_url(new moodle_url('/local/ckls/course.php', ['id' => $id]));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(format_string($course->title));
$PAGE->set_heading(format_string($course->title));
$PAGE->requires->css('/local/ckls/styles.css');

$sessions = local_ckls_get_visible_sessions($course->id);
$sessionitems = [];

foreach ($sessions as $session) {
    $datestr = '';
    if ($session->startat) {
        $datestr = userdate($session->startat);
        if ($session->endat) {
            $datestr .= ' - ' . userdate($session->endat);
        }
    }

    $canlaunch = has_capability('local/ckls:launch', context_system::instance());
    $sessionitems[] = [
        'title' => format_string($session->title),
        'status' => $session->status ?? '',
        'dates' => $datestr,
        'canlaunch' => $canlaunch,
        'launchurl' => $canlaunch
            ? (new moodle_url('/local/ckls/launch.php', ['sessionid' => $session->id, 'sesskey' => sesskey()]))->out(false)
            : '',
        'launchlabel' => get_string('access_training', 'local_ckls'),
    ];
}

echo $OUTPUT->header();

$renderer = $PAGE->get_renderer('local_ckls');
echo $renderer->render_course_detail((object) [
    'title' => format_string($course->title),
    'description' => format_text($course->description ?? '', FORMAT_HTML),
    'pictureurl' => $course->pictureurl ?: '',
    'hasimage' => !empty($course->pictureurl),
    'type' => $course->type ?? '',
    'duration' => $course->durationtext ?? '',
    'typelabel' => get_string('type', 'local_ckls'),
    'durationlabel' => get_string('duration', 'local_ckls'),
    'sessionslabel' => get_string('sessions', 'local_ckls'),
    'statuslabel' => get_string('session_status', 'local_ckls'),
    'dateslabel' => get_string('session_dates', 'local_ckls'),
    'sessions' => $sessionitems,
    'hassessions' => !empty($sessionitems),
    'nosessions' => get_string('no_sessions', 'local_ckls'),
    'backurl' => (new moodle_url('/local/ckls/index.php'))->out(false),
    'backlabel' => get_string('back_to_catalog', 'local_ckls'),
]);

echo $OUTPUT->footer();

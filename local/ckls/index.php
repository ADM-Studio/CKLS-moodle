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
 * Global CKLS training catalogue page.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/ckls/lib.php');

require_login();
require_capability('local/ckls:viewcatalog', context_system::instance());

$PAGE->set_url(new moodle_url('/local/ckls/index.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('catalogtitle', 'local_ckls'));
$PAGE->set_heading(get_string('catalogtitle', 'local_ckls'));
$PAGE->requires->css('/local/ckls/styles.css');

$courses = local_ckls_get_visible_courses();
$renderer = $PAGE->get_renderer('local_ckls');

$coursecards = [];
foreach ($courses as $course) {
    $card = local_ckls_build_course_card($course, [
        'variant' => 'default',
        'showcta' => true,
        'ctaurl' => (new moodle_url('/local/ckls/course.php', ['id' => $course->id]))->out(false),
        'ctalabel' => get_string('view_course', 'local_ckls'),
    ]);
    $coursecards[] = [
        'cardhtml' => $renderer->render_course_card($card),
    ];
}

echo $OUTPUT->header();

echo $renderer->render_catalog((object) [
    'courses' => $coursecards,
    'hascourses' => !empty($coursecards),
    'emptymessage' => get_string('catalogempty', 'local_ckls'),
]);

echo $OUTPUT->footer();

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
 * View a CKLS activity: launch training or show the landing page.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/local/ckls/lib.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT);
$preview = optional_param('preview', 0, PARAM_INT);

$cm = get_coursemodule_from_id('ckls', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('ckls', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/ckls:view', $context);

$PAGE->set_url('/mod/ckls/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

if (!mod_ckls_has_linked_session($instance)) {
    throw new moodle_exception('error_sessionmissing', 'ckls', new moodle_url('/course/view.php', ['id' => $course->id]));
}

[$session, $cklscourse] = mod_ckls_resolve_linked_records($instance);
$launchurl = mod_ckls_build_launch_url((int) $session->id, (int) $cm->id);
$openinnewtab = mod_ckls_instance_openinnewtab($instance);

if (!$preview) {
    ckls_view($instance, $course, $cm, $context);
}

if (!$preview && !$openinnewtab) {
    redirect($launchurl);
}

$modrenderer = $PAGE->get_renderer('mod_ckls');

echo $OUTPUT->header();

if (trim($instance->intro)) {
    echo $OUTPUT->box(format_module_intro('ckls', $instance, $cm->id), 'generalbox mod_introbox');
}

if ($openinnewtab && !$preview) {
    echo $OUTPUT->notification(get_string('openinnewtab_landing', 'ckls'), 'info');
}

if (mod_ckls_display_style_is_link((int) ($instance->displaystyle ?? CKLS_DISPLAY_DEFAULT))) {
    $linkattrs = ['class' => 'btn btn-link p-0'];
    if ($openinnewtab) {
        $linkattrs['target'] = '_blank';
        $linkattrs['rel'] = 'noopener noreferrer';
        $linkurl = $launchurl->out(false);
    } else {
        $linkurl = mod_ckls_build_view_url((int) $cm->id)->out(false);
    }
    echo html_writer::div(
        html_writer::link($linkurl, format_string($instance->name), $linkattrs),
        'local-ckls-preview-link'
    );
} else {
    $ctaoptions = mod_ckls_build_card_cta_options($instance, (int) $session->id, (int) $cm->id);
    $cardcontext = \mod_ckls\output\activity_card_builder::build($instance, $session, $cklscourse, array_merge([
        'extraclass' => 'local-ckls-activity-oncourse',
        'forcoursepage' => true,
    ], $ctaoptions));
    echo html_writer::div($modrenderer->render_activity_card($cardcontext), 'local-ckls-activity-oncourse');
}

echo $OUTPUT->footer();

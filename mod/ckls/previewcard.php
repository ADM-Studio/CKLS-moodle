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
 * Return the training card preview HTML for the activity settings form.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$sessionid = required_param('sessionid', PARAM_INT);
$displaystyle = optional_param('displaystyle', CKLS_DISPLAY_HORIZONTAL, PARAM_INT);
$courseid = optional_param('course', 0, PARAM_INT);
$showoncoursepage = optional_param('showoncoursepage', 1, PARAM_INT);
$activityname = optional_param('name', '', PARAM_TEXT);

require_login();
if ($courseid) {
    $context = context_course::instance($courseid);
} else {
    $context = context_system::instance();
}
require_capability('mod/ckls:addinstance', $context);

$html = mod_ckls_render_form_preview_html($sessionid, $displaystyle, $showoncoursepage, $activityname);

header('Content-Type: text/html; charset=utf-8');
if (trim($html) !== '') {
    echo html_writer::tag('h4', get_string('activity_preview', 'ckls'), ['class' => 'h6 text-muted mb-2']);
    echo $html;
}

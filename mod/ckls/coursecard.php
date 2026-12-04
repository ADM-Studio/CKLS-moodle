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
 * Return the training card HTML for a CKLS activity on the course page.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->dirroot . '/local/ckls/lib.php');

global $DB;

$cmid = required_param('cmid', PARAM_INT);

require_login();
$cmrecord = get_coursemodule_from_id('ckls', $cmid, 0, false, MUST_EXIST);
$course = get_course($cmrecord->course);
$cm = get_fast_modinfo($course)->get_cm($cmid);

require_capability('mod/ckls:view', $cm->context);

$instance = $DB->get_record('ckls', ['id' => $cm->instance], '*', MUST_EXIST);
if (!mod_ckls_instance_shows_card_on_coursepage($instance) || !mod_ckls_has_linked_session($instance)) {
    throw new moodle_exception('accessdenied', 'admin');
}

header('Content-Type: text/html; charset=utf-8');
echo mod_ckls_render_activity_card_html($instance, $cmid);

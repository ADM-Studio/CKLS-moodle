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
 * Launch a CKLS training session for the current user.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/ckls/lib.php');

require_login();

$sessionid = required_param('sessionid', PARAM_INT);
$cmid = optional_param('cmid', 0, PARAM_INT);

global $DB, $USER;

$session = $DB->get_record('local_ckls_session', ['id' => $sessionid], '*', MUST_EXIST);
$course = $DB->get_record('local_ckls_course', ['id' => $session->courseid], '*', MUST_EXIST);

if ($cmid) {
    require_sesskey();
    $cm = get_coursemodule_from_id('ckls', $cmid, 0, false, MUST_EXIST);
    require_capability('mod/ckls:view', \context_module::instance($cm->id));
} else {
    require_sesskey();
    require_capability('local/ckls:launch', context_system::instance());
}

if (!\local_ckls\launch\launch_gate::can_launch($session, $course, (int) $USER->id)) {
    throw new moodle_exception('session_not_available', 'local_ckls');
}

if (
    empty($session->ckls_uuid) || empty($course->ckls_uuid)
        || empty($session->ckls_id) || empty($course->ckls_id)
) {
    throw new moodle_exception('launch_failed', 'local_ckls');
}

try {
    $launcher = new \local_ckls\launch\launcher();
    $source = \local_ckls\launch\launch_gate::resolve_source($session, (int) $USER->id);
    $url = $launcher->launch($USER, $session, $course, $source);
    redirect($url);
} catch (\local_ckls\exception\ckls_exception $e) {
    throw new moodle_exception('launch_failed', 'local_ckls', '', $e->getMessage());
}

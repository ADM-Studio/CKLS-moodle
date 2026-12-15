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
 * Capabl Catalogue admin page: sync the CKLS catalogue, publish sessions and remove content.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_ckls_content');
require_capability('local/ckls:manage', context_system::instance());

$status = \local_ckls\external\api::get_sync_status();
$PAGE->requires->js_call_amd('local_ckls/capab_catalogue', 'init', [
    '[data-region="capab-catalogue"]',
    ['status' => $status],
]);

$lastsync = get_string('capab_footer_last_sync', 'local_ckls') . ': ' .
    ($status['last_sync_at'] ?: get_string('capab_footer_never', 'local_ckls'));
$syncdetails = '';
if (!empty($status['last_log'])) {
    $log = $status['last_log'];
    $syncdetails = get_string('capab_sync_details', 'local_ckls', (object) [
        'time' => $log['timecreated'],
        'courses' => $log['courses_synced'],
        'sessions' => $log['sessions_synced'],
        'duration' => $log['duration'],
    ]) . ($log['errormessage'] !== '' ? ' — ' . s($log['errormessage']) : '');
}

echo $OUTPUT->header();

echo html_writer::start_div('capab-catalogue', ['data-region' => 'capab-catalogue']);

echo html_writer::start_div('capab-catalogue__header d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3');
echo html_writer::start_div('capab-catalogue__header-title');
echo html_writer::tag('h2', get_string('admin_content', 'local_ckls'), ['class' => 'mb-1']);
echo html_writer::tag('p', get_string('capab_catalogue_help', 'local_ckls'), ['class' => 'text-muted mb-1']);
echo html_writer::tag(
    'p',
    html_writer::span(s($lastsync), '', ['data-region' => 'capab-last-sync']) .
        html_writer::span('', 'ms-2', ['data-region' => 'capab-connection-status', 'aria-live' => 'polite']),
    ['class' => 'small text-muted mb-0']
);
echo html_writer::end_div();
echo html_writer::start_div('capab-catalogue__header-actions d-flex gap-2');
echo html_writer::tag('button', get_string('test_connection', 'local_ckls'), [
    'type' => 'button',
    'class' => 'btn btn-outline-secondary',
    'data-action' => 'test-connection',
]);
echo html_writer::tag('button', get_string('sync_now', 'local_ckls'), [
    'type' => 'button',
    'class' => 'btn btn-primary',
    'data-action' => 'trigger-sync',
]);
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::div('', 'capab-catalogue__sync-progress mb-3 d-none', [
    'data-region' => 'capab-sync-progress',
    'aria-live' => 'polite',
]);

echo html_writer::div('', '', ['data-region' => 'capab-clear-blockers']);
echo html_writer::div('', 'capab-catalogue__library', ['data-region' => 'capab-library']);

echo html_writer::start_div('capab-catalogue__footer d-flex flex-wrap justify-content-between align-items-center ' .
    'gap-2 border-top mt-4 pt-3 small');
echo html_writer::span($syncdetails, 'text-muted', ['data-region' => 'capab-sync-details-body']);
echo html_writer::start_div('d-flex gap-2');
echo html_writer::tag('button', get_string('capab_refresh_library', 'local_ckls'), [
    'type' => 'button',
    'class' => 'btn btn-sm btn-link',
    'data-action' => 'refresh-library',
]);
echo html_writer::tag('button', get_string('capab_clear_library', 'local_ckls'), [
    'type' => 'button',
    'class' => 'btn btn-sm btn-link text-danger',
    'data-action' => 'clear-library',
    'title' => get_string('capab_clear_library_help', 'local_ckls'),
]);
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::end_div();

echo $OUTPUT->footer();

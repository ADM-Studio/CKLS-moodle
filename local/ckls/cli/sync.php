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
 * CLI script to sync CKLS training courses and sessions.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

$help = "Sync CKLS training courses and sessions into Moodle.\n\n" .
    "Options:\n" .
    "-h --help           Print help\n" .
    "-c --course=ID      Sync a single CKLS training course (and its sessions)\n";

[$options, $unrecognized] = cli_get_params(
    ['help' => false, 'course' => 0],
    ['h' => 'help', 'c' => 'course']
);

if ($options['help']) {
    echo $help;
    exit(0);
}

$coursecklsid = (int) $options['course'];
\core\cron::setup_user();

try {
    if ($coursecklsid > 0) {
        mtrace("Starting CKLS sync for training course {$coursecklsid}...");
        $result = (new \local_ckls\sync\course_sync())->execute_for_course($coursecklsid);
    } else {
        mtrace('Starting CKLS full sync...');
        $result = (new \local_ckls\sync\training_catalog_sync())->execute();
    }
    mtrace("Sync complete: {$result->courses_synced} course(s), {$result->sessions_synced} session(s).");
    exit(0);
} catch (\Throwable $e) {
    mtrace('CKLS sync failed: ' . $e->getMessage());
    exit(1);
}

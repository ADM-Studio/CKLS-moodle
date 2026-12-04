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

namespace local_ckls\task;

use local_ckls\sync\training_catalog_sync;

/**
 * Scheduled task that syncs CKLS training courses and sessions.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_courses extends \core\task\scheduled_task {
    /**
     * Task name shown in the admin interface.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_sync_courses', 'local_ckls');
    }

    /**
     * Run the sync.
     *
     * @return void
     */
    public function execute(): void {
        if (\local_ckls\sync\sync_progress::snapshot()['in_progress']) {
            mtrace('CKLS sync skipped: another sync is running.');
            return;
        }
        $sync = new training_catalog_sync();
        try {
            $sync->execute();
        } catch (\Throwable $e) {
            mtrace('CKLS sync failed: ' . $e->getMessage());
            throw $e;
        }
    }
}

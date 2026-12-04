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

namespace local_ckls\sync;

use local_ckls\task\sync_courses_adhoc;

/**
 * Queue the full catalogue sync and report its state.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_runner {
    /**
     * Class name of the full sync ad hoc task.
     *
     * @return string
     */
    private static function adhoc_classname(): string {
        return \core\task\manager::get_canonical_class_name(new sync_courses_adhoc());
    }

    /**
     * Queue a full sync for the next cron run, unless one is already queued or running.
     *
     * Ad hoc tasks cannot run inside a web request (core forbids cron user setup there).
     *
     * @return bool True when a new task was queued.
     */
    public static function queue_full_sync(): bool {
        $task = new sync_courses_adhoc();
        $task->set_custom_data((object) ['coursecklsid' => 0]);
        return \core\task\manager::queue_adhoc_task($task, true) !== false;
    }

    /**
     * Whether a full sync task is queued.
     *
     * @return bool
     */
    public static function has_pending_full_sync(): bool {
        global $DB;

        $classname = self::adhoc_classname();
        return $DB->record_exists('task_adhoc', ['classname' => $classname]);
    }

    /**
     * Whether a full sync task is running.
     *
     * @return bool
     */
    public static function has_running_full_sync(): bool {
        global $DB;

        $classname = self::adhoc_classname();
        return $DB->record_exists_select(
            'task_adhoc',
            'classname = :classname AND timestarted IS NOT NULL',
            ['classname' => $classname]
        );
    }

    /**
     * Whether a full sync is queued or running.
     *
     * @return bool
     */
    public static function is_full_sync_active(): bool {
        return self::has_pending_full_sync() || self::has_running_full_sync();
    }
}

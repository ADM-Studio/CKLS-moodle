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

use local_ckls\sync\course_sync;
use local_ckls\sync\training_catalog_sync;

/**
 * Ad hoc task that runs a full CKLS catalogue sync.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_courses_adhoc extends \core\task\adhoc_task {
    /**
     * Run the full catalogue sync.
     *
     * @return void
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        $coursecklsid = isset($data->coursecklsid) ? (int) $data->coursecklsid : 0;

        if ($coursecklsid > 0) {
            $sync = new course_sync();
            $sync->execute_for_course($coursecklsid);
            return;
        }

        $catalogsync = new training_catalog_sync();
        $catalogsync->execute();
    }
}

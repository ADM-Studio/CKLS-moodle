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

namespace local_ckls;

use local_ckls\external\api;

/**
 * Permission checks of the activity picker web services.
 *
 * @covers \local_ckls\external\api::list_published_catalog
 * @covers \local_ckls\external\api::get_linked_session
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class picker_permissions_test extends \advanced_testcase {
    /**
     * Create a CKLS course with one session published in the catalog.
     *
     * @return int Local session id
     */
    private function seed_published_session(): int {
        global $DB;

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 950,
            'ckls_uuid' => 'COURSE-UUID-950',
            'title' => 'Picker permission course',
            'type' => 'ELEARNING',
            'referencecode' => 'PERM-950',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        return (int) $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 951,
            'ckls_uuid' => 'SESSION-UUID-951',
            'courseid' => $courseid,
            'course_ckls_id' => 950,
            'title' => 'Picker permission cohort',
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    public function test_editing_teacher_can_use_picker_in_own_course(): void {
        $this->resetAfterTest();
        $sessionid = $this->seed_published_session();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);

        $catalog = api::list_published_catalog($course->id);
        $this->assertCount(1, $catalog['courses']);
        $this->assertSame('Picker permission course', $catalog['courses'][0]['title']);

        $linked = api::get_linked_session($course->id, $sessionid);
        $this->assertTrue($linked['published']);
        $this->assertSame($sessionid, $linked['session']['id']);
    }

    public function test_student_cannot_list_catalog(): void {
        $this->resetAfterTest();
        $this->seed_published_session();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);

        $this->expectException(\required_capability_exception::class);
        api::list_published_catalog($course->id);
    }

    public function test_student_cannot_get_linked_session(): void {
        $this->resetAfterTest();
        $sessionid = $this->seed_published_session();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);

        $this->expectException(\required_capability_exception::class);
        api::get_linked_session($course->id, $sessionid);
    }

    public function test_editing_teacher_cannot_use_picker_in_other_course(): void {
        $this->resetAfterTest();
        $this->seed_published_session();
        $owncourse = $this->getDataGenerator()->create_course();
        $othercourse = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($owncourse, 'editingteacher');
        $this->setUser($teacher);

        $this->expectException(\moodle_exception::class);
        api::list_published_catalog($othercourse->id);
    }
}

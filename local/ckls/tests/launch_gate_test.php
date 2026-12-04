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

/**
 * Tests for launch gate.
 *
 * @covers \local_ckls\launch\launch_gate
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class launch_gate_test extends \advanced_testcase {
    public function test_catalog_published_session_allows_launch(): void {
        global $DB;
        $this->resetAfterTest();

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 500,
            'ckls_uuid' => 'COURSE-UUID-500',
            'title' => 'Test course',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 600,
            'ckls_uuid' => 'SESSION-UUID-600',
            'courseid' => $courseid,
            'course_ckls_id' => 500,
            'title' => 'Session',
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $course = $DB->get_record('local_ckls_course', ['id' => $courseid]);
        $session = $DB->get_record('local_ckls_session', ['id' => $sessionid]);
        $user = $this->getDataGenerator()->create_user();

        $this->assertTrue(\local_ckls\launch\launch_gate::can_launch($session, $course, (int) $user->id));
        $this->assertEquals('catalog', \local_ckls\launch\launch_gate::resolve_source($session, (int) $user->id));
    }

    public function test_hidden_session_blocks_launch(): void {
        global $DB;
        $this->resetAfterTest();

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 501,
            'ckls_uuid' => 'COURSE-UUID-501',
            'title' => 'Hidden course',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 601,
            'ckls_uuid' => 'SESSION-UUID-601',
            'courseid' => $courseid,
            'course_ckls_id' => 501,
            'title' => 'Hidden session',
            'syncedat' => $now,
            'visible' => 0,
            'published_catalog' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $course = $DB->get_record('local_ckls_course', ['id' => $courseid]);
        $session = $DB->get_record('local_ckls_session', ['id' => $sessionid]);
        $user = $this->getDataGenerator()->create_user();

        $this->assertFalse(\local_ckls\launch\launch_gate::can_launch($session, $course, (int) $user->id));
    }
}

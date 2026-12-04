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

use local_ckls\exception\ckls_exception;
use local_ckls\library\remover;

/**
 * Tests for library remover.
 *
 * @covers \local_ckls\library\remover
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class library_remover_test extends \advanced_testcase {
    /**
     * Create a local course with one session.
     *
     * @return array{courseid: int, sessionid: int}
     */
    private function seed_course_with_session(): array {
        global $DB;

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 900,
            'ckls_uuid' => 'COURSE-UUID-900',
            'title' => 'Removable course',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'importedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 901,
            'ckls_uuid' => 'SESSION-UUID-901',
            'courseid' => $courseid,
            'course_ckls_id' => 900,
            'title' => 'Session removable',
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $DB->insert_record('local_ckls_session_publish', (object) [
            'sessionid' => $sessionid,
            'target' => 'catalog',
            'moodlecourseid' => null,
            'cmid' => null,
            'publishedby' => 2,
            'timecreated' => $now,
        ]);

        return [
            'courseid' => (int) $courseid,
            'sessionid' => (int) $sessionid,
        ];
    }

    /**
     * Create a second local course with one session.
     *
     * @return array{courseid: int, sessionid: int}
     */
    private function seed_second_course_with_session(): array {
        global $DB;

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 902,
            'ckls_uuid' => 'COURSE-UUID-902',
            'title' => 'Second course',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 903,
            'ckls_uuid' => 'SESSION-UUID-903',
            'courseid' => $courseid,
            'course_ckls_id' => 902,
            'title' => 'Session 2',
            'syncedat' => $now,
            'visible' => 0,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        return [
            'courseid' => (int) $courseid,
            'sessionid' => (int) $sessionid,
        ];
    }

    public function test_remove_course_with_no_mod_links(): void {
        global $DB;
        $this->resetAfterTest();

        $data = $this->seed_course_with_session();
        remover::remove_course($data['courseid']);

        $this->assertFalse($DB->record_exists('local_ckls_course', ['id' => $data['courseid']]));
        $this->assertFalse($DB->record_exists('local_ckls_session', ['id' => $data['sessionid']]));
        $this->assertFalse($DB->record_exists('local_ckls_session_publish', ['sessionid' => $data['sessionid']]));
    }

    public function test_remove_course_blocked_by_ckls_activity(): void {
        global $DB;
        $this->resetAfterTest();

        if (!$DB->get_manager()->table_exists('ckls')) {
            $this->markTestSkipped('mod_ckls not installed');
        }

        $data = $this->seed_course_with_session();
        $moodlecourse = $this->getDataGenerator()->create_course();

        $this->getDataGenerator()->create_module('ckls', [
            'course' => $moodlecourse->id,
            'name' => 'Linked CKLS activity',
            'ckls_sessionid' => $data['sessionid'],
        ]);

        $this->expectException(ckls_exception::class);
        remover::remove_course($data['courseid']);

        $this->assertTrue($DB->record_exists('local_ckls_course', ['id' => $data['courseid']]));
    }

    public function test_orphan_ckls_instance_does_not_block_removal(): void {
        global $DB;
        $this->resetAfterTest();

        if (!$DB->get_manager()->table_exists('ckls')) {
            $this->markTestSkipped('mod_ckls not installed');
        }

        $data = $this->seed_course_with_session();
        $moodlecourse = $this->getDataGenerator()->create_course();

        $DB->insert_record('ckls', (object) [
            'course' => $moodlecourse->id,
            'name' => 'Orphan CKLS activity',
            'intro' => '',
            'introformat' => 1,
            'ckls_sessionid' => $data['sessionid'],
            'displaystyle' => 0,
            'timemodified' => time(),
        ]);

        remover::remove_course($data['courseid']);

        $this->assertFalse($DB->record_exists('local_ckls_course', ['id' => $data['courseid']]));
        $this->assertFalse($DB->record_exists('local_ckls_session', ['id' => $data['sessionid']]));
    }

    public function test_stale_publish_record_does_not_block_clear(): void {
        global $DB;
        $this->resetAfterTest();

        $data = $this->seed_course_with_session();
        $now = time();

        $DB->insert_record('local_ckls_session_publish', (object) [
            'sessionid' => $data['sessionid'],
            'target' => 'mod',
            'moodlecourseid' => 1,
            'cmid' => 999999,
            'publishedby' => 2,
            'timecreated' => $now,
        ]);

        $result = remover::clear_library();

        $this->assertSame(1, $result['removed_courses']);
        $this->assertSame(1, $result['removed_sessions']);
        $this->assertSame([], $result['blockers']);
        $this->assertEquals(0, $DB->count_records('local_ckls_course'));
    }

    public function test_clear_library_with_no_blockers(): void {
        global $DB;
        $this->resetAfterTest();

        $this->seed_course_with_session();
        $this->seed_second_course_with_session();

        $result = remover::clear_library();

        $this->assertSame(2, $result['removed_courses']);
        $this->assertSame(2, $result['removed_sessions']);
        $this->assertSame([], $result['blockers']);
        $this->assertEquals(0, $DB->count_records('local_ckls_course'));
        $this->assertEquals(0, $DB->count_records('local_ckls_session'));
    }

    public function test_clear_library_partial_when_activity_linked(): void {
        global $DB;
        $this->resetAfterTest();

        if (!$DB->get_manager()->table_exists('ckls')) {
            $this->markTestSkipped('mod_ckls not installed');
        }

        $blocked = $this->seed_course_with_session();
        $this->seed_second_course_with_session();
        $moodlecourse = $this->getDataGenerator()->create_course();

        $this->getDataGenerator()->create_module('ckls', [
            'course' => $moodlecourse->id,
            'name' => 'Blocking activity',
            'ckls_sessionid' => $blocked['sessionid'],
        ]);

        $result = remover::clear_library();

        $this->assertSame(1, $result['removed_courses']);
        $this->assertSame(1, $result['removed_sessions']);
        $this->assertCount(1, $result['blockers']);
        // Activity names are synced from the CKLS course title on creation.
        $this->assertSame('Removable course', $result['blockers'][0]['activityname']);
        $this->assertGreaterThan(0, $result['blockers'][0]['cmid']);
        $this->assertNotEmpty($result['blockers'][0]['editurl']);
        $this->assertEquals(1, $DB->count_records('local_ckls_course'));
        $this->assertTrue($DB->record_exists('local_ckls_course', ['id' => $blocked['courseid']]));
    }
}

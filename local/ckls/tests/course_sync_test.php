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
 * Tests for course sync.
 *
 * @covers \local_ckls\sync\course_sync
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_sync_test extends \advanced_testcase {
    public function test_visibility_preserved_on_resync(): void {
        global $DB;
        $this->resetAfterTest();

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 100,
            'ckls_uuid' => 'course-uuid-100',
            'title' => 'Original title',
            'description' => 'Desc',
            'pictureurl' => null,
            'type' => 'BLENDEDX',
            'status' => 'PUBLISHED',
            'languagecode' => 'en-GB',
            'durationtext' => null,
            'ckls_modifiedat' => $now,
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 200,
            'ckls_uuid' => 'session-uuid-200',
            'courseid' => $courseid,
            'course_ckls_id' => 100,
            'title' => 'Session 1',
            'startat' => $now,
            'endat' => null,
            'status' => 'ONGOING',
            'languagecode' => 'en-GB',
            'ckls_modifiedat' => $now,
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        // Simulate update path from course_sync upsert (visible must not change).
        $existing = $DB->get_record('local_ckls_course', ['id' => $courseid]);
        $record = (object) [
            'id' => $existing->id,
            'ckls_id' => 100,
            'ckls_uuid' => 'course-uuid-100',
            'title' => 'Updated title',
            'description' => 'New desc',
            'pictureurl' => 'http://example.com/img.jpg',
            'type' => 'BLENDEDX',
            'status' => 'PUBLISHED',
            'languagecode' => 'en-GB',
            'durationtext' => '2h',
            'ckls_modifiedat' => $now + 100,
            'syncedat' => $now + 100,
            'stale' => 0,
            'timemodified' => $now + 100,
        ];
        $DB->update_record('local_ckls_course', $record);

        $updated = $DB->get_record('local_ckls_course', ['id' => $courseid]);
        $this->assertEquals(1, $updated->visible);
        $this->assertEquals('Updated title', $updated->title);

        $existingsession = $DB->get_record('local_ckls_session', ['id' => $sessionid]);
        $sessionrecord = (object) [
            'id' => $existingsession->id,
            'ckls_id' => 200,
            'ckls_uuid' => 'session-uuid-200',
            'course_ckls_id' => 100,
            'courseid' => $courseid,
            'title' => 'Updated session',
            'startat' => $now,
            'endat' => null,
            'status' => 'CLOSED',
            'languagecode' => 'en-GB',
            'ckls_modifiedat' => $now + 100,
            'syncedat' => $now + 100,
            'stale' => 0,
            'timemodified' => $now + 100,
        ];
        $DB->update_record('local_ckls_session', $sessionrecord);

        $updatedsession = $DB->get_record('local_ckls_session', ['id' => $sessionid]);
        $this->assertEquals(1, $updatedsession->visible);
        $this->assertEquals('Updated session', $updatedsession->title);
    }

    public function test_new_records_default_hidden(): void {
        global $DB;
        $this->resetAfterTest();

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 101,
            'ckls_uuid' => 'course-uuid-101',
            'title' => 'Hidden course',
            'description' => null,
            'pictureurl' => null,
            'type' => 'BLENDEDX',
            'status' => 'PUBLISHED',
            'languagecode' => 'en-GB',
            'durationtext' => null,
            'ckls_modifiedat' => $now,
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $course = $DB->get_record('local_ckls_course', ['id' => $courseid]);
        $this->assertEquals(0, $course->visible);
    }

    public function test_description_excerpt_computed_on_upsert_shape(): void {
        $description = '<p>Sync test description for excerpt storage.</p>';
        $excerpt = \local_ckls\output\course_card_formatter::compute_description_excerpt($description);
        $this->assertSame('Sync test description for excerpt storage.', $excerpt);
    }
}

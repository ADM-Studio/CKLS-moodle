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
 * Tests for get linked session.
 *
 * @covers \local_ckls\external\api::get_linked_session
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_linked_session_test extends \advanced_testcase {
    /**
     * Create a course with a published and an unpublished session.
     *
     * @return array{publishedsessionid: int, unpublishedsessionid: int}
     */
    private function seed_sessions(): array {
        global $DB;

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 920,
            'ckls_uuid' => 'COURSE-UUID-920',
            'title' => 'Linked session course',
            'type' => 'BLENDEDX',
            'durationtext' => '4h',
            'languagecode' => 'en-US',
            'referencecode' => 'LNK-920',
            'description' => '<p>Description.</p>',
            'descriptionexcerpt' => 'Description.',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $publishedsessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 921,
            'ckls_uuid' => 'SESSION-UUID-921',
            'courseid' => $courseid,
            'course_ckls_id' => 920,
            'title' => 'Published cohort',
            'status' => 'ONGOING',
            'languagecode' => 'en-US',
            'startat' => $now,
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        foreach (['en-US', 'fr-FR'] as $code) {
            $DB->insert_record('local_ckls_session_language', (object) [
                'sessionid' => $publishedsessionid,
                'languagecode' => $code,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        $unpublishedsessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 922,
            'ckls_uuid' => 'SESSION-UUID-922',
            'courseid' => $courseid,
            'course_ckls_id' => 920,
            'title' => 'Unpublished cohort',
            'status' => 'PLANNED',
            'startat' => $now,
            'syncedat' => $now,
            'visible' => 0,
            'published_catalog' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        return [
            'publishedsessionid' => (int) $publishedsessionid,
            'unpublishedsessionid' => (int) $unpublishedsessionid,
        ];
    }

    public function test_get_linked_session_returns_published_course(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->seed_sessions();
        $course = $this->getDataGenerator()->create_course();

        $result = api::get_linked_session($course->id, $data['publishedsessionid']);

        $this->assertTrue($result['published']);
        $this->assertSame('', $result['unavailablereason']);
        $this->assertSame('Linked session course', $result['course']['title']);
        $this->assertTrue($result['course']['haslanguage']);
        $this->assertSame('EN', $result['course']['languageshort']);
        $this->assertSame($data['publishedsessionid'], $result['session']['id']);
        $this->assertSame('Published cohort', $result['session']['title']);
        $this->assertSame(['en-US', 'fr-FR'], $result['session']['languages']);
        $this->assertCount(2, $result['session']['languagechips']);
    }

    public function test_get_linked_session_flags_unpublished(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $data = $this->seed_sessions();
        $course = $this->getDataGenerator()->create_course();

        $result = api::get_linked_session($course->id, $data['unpublishedsessionid']);

        $this->assertFalse($result['published']);
        $this->assertNotEmpty($result['unavailablereason']);
        $this->assertSame('Unpublished cohort', $result['session']['title']);
    }
}

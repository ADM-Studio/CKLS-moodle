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

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../lib.php');

/**
 * Tests for published catalog.
 *
 * @covers ::local_ckls_get_published_catalog
 * @covers ::local_ckls_require_published_session
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class published_catalog_test extends \advanced_testcase {
    /**
     * Create published and unpublished catalog data.
     *
     * @return array{courseid: int, publishedsessionid: int, hiddensessionid: int}
     */
    private function seed_catalog_data(): array {
        global $DB;

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 700,
            'ckls_uuid' => 'COURSE-UUID-700',
            'title' => 'Leadership training',
            'description' => '<p>Develop leadership skills in this program.</p>',
            'descriptionexcerpt' => 'Develop leadership skills in this program.',
            'pictureurl' => 'https://example.com/lead.jpg',
            'type' => 'BLENDEDX',
            'durationtext' => '3h',
            'languagecode' => 'en-GB',
            'referencecode' => 'LEAD-101',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $publishedsessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 701,
            'ckls_uuid' => 'SESSION-UUID-701',
            'courseid' => $courseid,
            'course_ckls_id' => 700,
            'title' => 'Leadership cohort A',
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $hiddensessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 702,
            'ckls_uuid' => 'SESSION-UUID-702',
            'courseid' => $courseid,
            'course_ckls_id' => 700,
            'title' => 'Leadership cohort B',
            'syncedat' => $now,
            'visible' => 0,
            'published_catalog' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        return [
            'courseid' => (int) $courseid,
            'publishedsessionid' => (int) $publishedsessionid,
            'hiddensessionid' => (int) $hiddensessionid,
        ];
    }

    public function test_published_catalog_returns_only_published_sessions(): void {
        $this->resetAfterTest();
        $this->seed_catalog_data();

        $catalog = local_ckls_get_published_catalog();

        $this->assertCount(1, $catalog['courses']);
        $this->assertSame('Leadership training', $catalog['courses'][0]['title']);
        $this->assertSame('https://example.com/lead.jpg', $catalog['courses'][0]['pictureurl']);
        $this->assertSame('en-GB', $catalog['courses'][0]['languagecode']);
        $this->assertSame('3h', $catalog['courses'][0]['durationtext']);
        $this->assertSame('Develop leadership skills in this program.', $catalog['courses'][0]['descriptionexcerpt']);
        $this->assertCount(1, $catalog['courses'][0]['sessions']);
        $this->assertSame('Leadership cohort A', $catalog['courses'][0]['sessions'][0]['title']);
    }

    public function test_published_catalog_filters_by_course_title(): void {
        $this->resetAfterTest();
        $this->seed_catalog_data();

        $catalog = local_ckls_get_published_catalog('Leadership');

        $this->assertCount(1, $catalog['courses']);
        $this->assertCount(1, $catalog['courses'][0]['sessions']);
    }

    public function test_published_catalog_filters_by_session_title(): void {
        $this->resetAfterTest();
        $this->seed_catalog_data();

        $catalog = local_ckls_get_published_catalog('cohort A');

        $this->assertCount(1, $catalog['courses']);
        $this->assertCount(1, $catalog['courses'][0]['sessions']);
        $this->assertSame('Leadership cohort A', $catalog['courses'][0]['sessions'][0]['title']);
    }

    public function test_require_published_session_accepts_published(): void {
        $this->resetAfterTest();
        $data = $this->seed_catalog_data();

        $session = local_ckls_require_published_session($data['publishedsessionid']);
        $this->assertSame($data['publishedsessionid'], (int) $session->id);
    }

    public function test_require_published_session_rejects_hidden(): void {
        $this->resetAfterTest();
        $data = $this->seed_catalog_data();

        $this->expectException(\moodle_exception::class);
        local_ckls_require_published_session($data['hiddensessionid']);
    }
}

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

namespace mod_ckls;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../lib.php');

use mod_ckls\sync\course_metadata_sync;

/**
 * Tests for course metadata sync.
 *
 * @covers \mod_ckls\sync\course_metadata_sync
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_metadata_sync_test extends \advanced_testcase {
    // Sync logs debugging() when the CKLS API is not configured; tests call resetDebugging() after each sync.

    /**
     * Create a local course and session.
     *
     * @param string $description
     * @param string $pictureurl
     * @param string $title
     * @return array
     */
    private function seed_ckls_records(
        string $description = '',
        string $pictureurl = '',
        string $title = 'Metadata sync course'
    ): array {
        global $DB;

        $now = time();
        $localcourseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 900,
            'ckls_uuid' => 'COURSE-UUID-900',
            'title' => $title,
            'description' => $description,
            'pictureurl' => $pictureurl,
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 901,
            'ckls_uuid' => 'SESSION-UUID-901',
            'courseid' => $localcourseid,
            'course_ckls_id' => 900,
            'title' => $title,
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        return [(int) $localcourseid, (int) $sessionid];
    }

    public function test_sync_fills_empty_summary_on_single_activity_course(): void {
        global $DB;
        $this->resetAfterTest();

        [, $sessionid] = $this->seed_ckls_records('<p>CKLS description</p>');
        $moodlecourse = $this->getDataGenerator()->create_course(['format' => 'singleactivity', 'summary' => '']);

        course_metadata_sync::sync_for_activity((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $updated = $DB->get_record('course', ['id' => $moodlecourse->id], 'summary, summaryformat', MUST_EXIST);
        $this->assertStringContainsString('CKLS description', $updated->summary);
        $this->assertSame((string) FORMAT_HTML, (string) $updated->summaryformat);
    }

    public function test_sync_preserves_existing_summary(): void {
        global $DB;
        $this->resetAfterTest();

        [, $sessionid] = $this->seed_ckls_records('<p>CKLS description</p>');
        $moodlecourse = $this->getDataGenerator()->create_course([
            'format' => 'singleactivity',
            'summary' => 'Manual summary',
            'summaryformat' => FORMAT_HTML,
        ]);

        course_metadata_sync::sync_for_activity((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $updated = $DB->get_record('course', ['id' => $moodlecourse->id], 'summary', MUST_EXIST);
        $this->assertSame('Manual summary', $updated->summary);
    }

    public function test_sync_skips_non_single_activity_course(): void {
        global $DB;
        $this->resetAfterTest();

        [, $sessionid] = $this->seed_ckls_records('<p>CKLS description</p>');
        $moodlecourse = $this->getDataGenerator()->create_course(['format' => 'topics', 'summary' => '']);

        course_metadata_sync::sync_for_activity((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $updated = $DB->get_record('course', ['id' => $moodlecourse->id], 'summary', MUST_EXIST);
        $this->assertSame('', $updated->summary);
    }

    public function test_sync_skips_image_when_overview_file_exists(): void {
        global $CFG, $DB;
        $this->resetAfterTest();

        [, $sessionid] = $this->seed_ckls_records('', 'https://example.com/image.jpg');
        $moodlecourse = $this->getDataGenerator()->create_course(['format' => 'singleactivity']);

        $fs = get_file_storage();
        $context = \context_course::instance($moodlecourse->id);
        $existing = $fs->create_file_from_pathname((object) [
            'contextid' => $context->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'logo.png',
        ], $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');

        course_metadata_sync::sync_for_activity((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $files = $fs->get_area_files($context->id, 'course', 'overviewfiles', 0, 'itemid, filepath, filename', false);
        $this->assertCount(1, $files);
        $this->assertEquals($existing->get_id(), reset($files)->get_id());
    }

    public function test_mod_ckls_sync_course_metadata_wrapper(): void {
        global $DB;
        $this->resetAfterTest();

        [, $sessionid] = $this->seed_ckls_records('<p>Wrapper test</p>');
        $moodlecourse = $this->getDataGenerator()->create_course(['format' => 'singleactivity', 'summary' => '']);

        mod_ckls_sync_course_metadata((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $updated = $DB->get_record('course', ['id' => $moodlecourse->id], 'summary', MUST_EXIST);
        $this->assertStringContainsString('Wrapper test', $updated->summary);
    }

    public function test_resolve_picture_url_uses_db_value(): void {
        global $DB;
        $this->resetAfterTest();

        [$localcourseid] = $this->seed_ckls_records('', 'https://example.com/thumb.jpg');
        $course = $DB->get_record('local_ckls_course', ['id' => $localcourseid], '*', MUST_EXIST);

        $this->assertSame('https://example.com/thumb.jpg', course_metadata_sync::resolve_picture_url($course));
    }

    public function test_guess_overview_filename(): void {
        $this->assertSame('thumbnail.jpg', course_metadata_sync::guess_overview_filename('https://example.com/picture'));
        $this->assertSame(
            'cover.png',
            course_metadata_sync::guess_overview_filename('https://example.com/path/cover.png?token=abc')
        );
    }

    public function test_store_overview_image_from_fixture(): void {
        global $CFG;
        $this->resetAfterTest();

        $moodlecourse = $this->getDataGenerator()->create_course(['format' => 'singleactivity']);
        $content = file_get_contents($CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');

        $this->assertTrue(course_metadata_sync::store_overview_image(
            (int) $moodlecourse->id,
            $content,
            'logo.png'
        ));
        $this->assertNotNull(course_get_courseimage(get_course($moodlecourse->id)));
    }

    public function test_build_shortname_from_title(): void {
        $this->assertSame('leadership-101', course_metadata_sync::build_shortname_from_title('Leadership 101!'));
        $this->assertSame('ckls-course', course_metadata_sync::build_shortname_from_title(''));
        $this->assertSame('ckls-course', course_metadata_sync::build_shortname_from_title('!!!'));
    }

    public function test_build_unique_shortname_appends_courseid_on_collision(): void {
        $this->resetAfterTest();

        $existing = $this->getDataGenerator()->create_course([
            'shortname' => 'metadata-sync-course',
            'fullname' => 'Existing course',
        ]);
        $target = $this->getDataGenerator()->create_course([
            'shortname' => 'manual-shortname',
            'fullname' => 'Target course',
        ]);

        $shortname = course_metadata_sync::build_unique_shortname('Metadata sync course', (int) $target->id);

        $this->assertSame('metadata-sync-course-' . $target->id, $shortname);
        $this->assertNotSame($existing->shortname, $shortname);
    }

    public function test_sync_updates_names_on_single_activity_course(): void {
        global $DB;
        $this->resetAfterTest();

        [, $sessionid] = $this->seed_ckls_records('', '', 'Leadership 101');
        $moodlecourse = $this->getDataGenerator()->create_course([
            'format' => 'singleactivity',
            'fullname' => 'Manual full name',
            'shortname' => 'manual-shortname',
        ]);

        course_metadata_sync::sync_for_activity((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $updated = $DB->get_record('course', ['id' => $moodlecourse->id], 'fullname, shortname', MUST_EXIST);
        $this->assertSame('Leadership 101', $updated->fullname);
        $this->assertSame('leadership-101', $updated->shortname);
    }

    public function test_sync_overwrites_existing_names_on_save(): void {
        global $DB;
        $this->resetAfterTest();

        [$localcourseid, $sessionid] = $this->seed_ckls_records('', '', 'Original title');
        $moodlecourse = $this->getDataGenerator()->create_course([
            'format' => 'singleactivity',
            'fullname' => 'Original title',
            'shortname' => 'original-title',
        ]);

        course_metadata_sync::sync_for_activity((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $DB->set_field('local_ckls_course', 'title', 'Updated training title', ['id' => $localcourseid]);

        course_metadata_sync::sync_for_activity((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $updated = $DB->get_record('course', ['id' => $moodlecourse->id], 'fullname, shortname', MUST_EXIST);
        $this->assertSame('Updated training title', $updated->fullname);
        $this->assertSame('updated-training-title', $updated->shortname);
    }

    public function test_sync_skips_names_for_non_single_activity_course(): void {
        global $DB;
        $this->resetAfterTest();

        [, $sessionid] = $this->seed_ckls_records('', '', 'Leadership 101');
        $moodlecourse = $this->getDataGenerator()->create_course([
            'format' => 'topics',
            'fullname' => 'Manual full name',
            'shortname' => 'manual-shortname',
        ]);

        course_metadata_sync::sync_for_activity((int) $moodlecourse->id, $sessionid);

        $this->resetDebugging();

        $updated = $DB->get_record('course', ['id' => $moodlecourse->id], 'fullname, shortname', MUST_EXIST);
        $this->assertSame('Manual full name', $updated->fullname);
        $this->assertSame('manual-shortname', $updated->shortname);
    }
}

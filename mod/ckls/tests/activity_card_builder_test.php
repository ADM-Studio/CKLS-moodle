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
global $CFG;
require_once($CFG->dirroot . '/local/ckls/lib.php');

use mod_ckls\output\activity_card_builder;

/**
 * Tests for activity card builder.
 *
 * @covers \mod_ckls\output\activity_card_builder
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_card_builder_test extends \advanced_testcase {
    /**
     * Create a local course and session.
     *
     * @return array
     */
    private function seed_records(): array {
        global $DB;

        $now = time();
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 810,
            'ckls_uuid' => 'COURSE-UUID-810',
            'title' => 'Leadership essentials',
            'type' => 'BLENDEDX',
            'durationtext' => '42 min',
            'languagecode' => 'en-US',
            'referencecode' => 'SKTL001',
            'description' => '<p>Course description.</p>',
            'descriptionexcerpt' => 'Course description.',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 811,
            'ckls_uuid' => 'SESSION-UUID-811',
            'courseid' => $courseid,
            'course_ckls_id' => 810,
            'title' => 'Leadership essentials',
            'status' => 'ONGOING',
            'languagecode' => 'en-US',
            'startat' => strtotime('2022-12-10 00:00:00'),
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        foreach (['en-US', 'fr-FR'] as $code) {
            $DB->insert_record('local_ckls_session_language', (object) [
                'sessionid' => $sessionid,
                'languagecode' => $code,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        return [
            'cklscourse' => $DB->get_record('local_ckls_course', ['id' => $courseid], '*', MUST_EXIST),
            'session' => $DB->get_record('local_ckls_session', ['id' => $sessionid], '*', MUST_EXIST),
        ];
    }

    public function test_build_includes_session_footer_without_duplicate_title(): void {
        $this->resetAfterTest();
        $data = $this->seed_records();

        $instance = (object) [
            'displaystyle' => CKLS_DISPLAY_DEFAULT,
        ];

        $context = activity_card_builder::build(
            $instance,
            $data['session'],
            $data['cklscourse'],
            ['showcta' => true, 'ctaurl' => 'https://example.com/launch']
        );

        $this->assertFalse($context['hassessionfooter']);
        $this->assertFalse($context['showsessiontitle']);
        $this->assertSame('ONGOING', $context['status']);
        $this->assertNotEmpty($context['dates']);
        $this->assertTrue($context['showcta']);
        $this->assertTrue($context['variant_default']);
        $this->assertSame('ongoing', $context['statusclass']);
        $this->assertTrue($context['haslanguage']);
        $this->assertTrue($context['haslanguagechips']);
        $this->assertTrue($context['hasmultiplelanguages']);
        $this->assertCount(2, $context['languagechips']);
        $this->assertSame('EN', $context['languageshort']);
        $this->assertTrue($context['hasmeta']);
    }

    public function test_build_shows_session_title_when_different_from_course(): void {
        $this->resetAfterTest();
        $data = $this->seed_records();
        $data['session']->title = 'Cohort B — Paris';

        $context = activity_card_builder::build_session_context(
            $data['session'],
            $data['cklscourse'],
            'default'
        );

        $this->assertTrue($context['showsessiontitle']);
        $this->assertTrue($context['hassessionfooter']);
        $this->assertSame('Cohort B — Paris', $context['sessiontitle']);
    }

    public function test_build_sets_compact_variant_flags(): void {
        $this->resetAfterTest();
        $data = $this->seed_records();

        $instance = (object) [
            'displaystyle' => CKLS_DISPLAY_COMPACT,
        ];

        $context = activity_card_builder::build(
            $instance,
            $data['session'],
            $data['cklscourse'],
            []
        );

        $this->assertTrue($context['variant_compact']);
        $this->assertFalse($context['hassessionfooter']);
    }
}

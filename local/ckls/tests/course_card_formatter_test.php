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

use local_ckls\output\course_card_formatter;

/**
 * Tests for course card formatter.
 *
 * @covers \local_ckls\output\course_card_formatter
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_card_formatter_test extends \advanced_testcase {
    public function test_compute_description_excerpt_truncates_long_text(): void {
        $long = str_repeat('Word ', 40);
        $excerpt = course_card_formatter::compute_description_excerpt($long);
        $this->assertNotNull($excerpt);
        $this->assertLessThanOrEqual(123, \core_text::strlen($excerpt));
        $this->assertStringEndsWith('…', $excerpt);
    }

    public function test_compute_description_excerpt_strips_html(): void {
        $excerpt = course_card_formatter::compute_description_excerpt('<p>Hello <strong>world</strong></p>');
        $this->assertSame('Hello world', $excerpt);
    }

    public function test_from_db_record_includes_card_fields(): void {
        $this->resetAfterTest();

        $course = (object) [
            'title' => 'Leadership essentials',
            'pictureurl' => 'https://example.com/img.jpg',
            'type' => 'BLENDEDX',
            'durationtext' => '2h',
            'languagecode' => 'en-GB',
            'description' => '<p>Full description text here.</p>',
            'descriptionexcerpt' => 'Full description text here.',
            'referencecode' => 'LEAD-101',
        ];

        $card = course_card_formatter::from_db_record($course, ['variant' => 'default']);

        $this->assertSame('Leadership essentials', $card['title']);
        $this->assertTrue($card['hasimage']);
        $this->assertSame('BLENDEDX', $card['type']);
        $this->assertSame('blendedx', $card['typeclass']);
        $this->assertSame('2h', $card['duration']);
        $this->assertSame('en-GB', $card['languagecode']);
        $this->assertSame('EN', $card['language']);
        $this->assertSame('default', $card['variant']);
        $this->assertTrue($card['hasdescription']);
    }

    public function test_extract_v1_picture_url_checks_common_keys(): void {
        $this->assertSame(
            'https://example.com/a.jpg',
            course_card_formatter::extract_v1_picture_url(['thumbnail' => 'https://example.com/a.jpg'])
        );
        $this->assertSame(
            'https://example.com/b.jpg',
            course_card_formatter::extract_v1_picture_url(['pictureUrl' => 'https://example.com/b.jpg'])
        );
        $this->assertSame('', course_card_formatter::extract_v1_picture_url([]));
    }

    public function test_from_v1_search_hit_maps_v1_fields(): void {
        $card = course_card_formatter::from_v1_search_hit([
            'guid' => 'A1B2C3D4-E5F6-7890-ABCD-EF1234567890',
            'title' => 'Team building basics',
            'type' => 'elearning',
            'code' => 'TEAM-101',
            'duration' => '1h',
            'language' => 'en-GB',
            'description' => '<p>Learn to work as a team.</p>',
            'thumbnail' => 'https://example.com/team.jpg',
        ], ['variant' => 'horizontal']);

        $this->assertSame('Team building basics', $card['title']);
        $this->assertTrue($card['hasimage']);
        $this->assertSame('ELEARNING', $card['type']);
        $this->assertSame('elearning', $card['typeclass']);
        $this->assertSame('1h', $card['duration']);
        $this->assertSame('en-GB', $card['languagecode']);
        $this->assertSame('EN', $card['language']);
        $this->assertSame('TEAM-101', $card['referencecode']);
        $this->assertTrue($card['hasdescription']);
    }

    public function test_from_search_hit_delegates_to_v1_path(): void {
        $v1item = [
            'title' => 'Delegated course',
            'type' => 'blended',
            'code' => 'DEL-001',
            'thumbnail' => '',
        ];

        $this->assertSame(
            course_card_formatter::from_v1_search_hit($v1item),
            course_card_formatter::from_search_hit($v1item)
        );
    }

    public function test_from_v2_payload_maps_api_fields(): void {
        $card = course_card_formatter::from_v2_payload([
            'title' => 'API course',
            'pictureUrl' => 'https://example.com/p.jpg',
            'type' => 'ELEARNING',
            'durationText' => '30 min',
            'languageCode' => 'fr-FR',
            'description' => 'Course description from API.',
            'referenceCode' => 'API-001',
        ]);

        $this->assertSame('API course', $card['title']);
        $this->assertTrue($card['hasimage']);
        $this->assertSame('ELEARNING', $card['type']);
        $this->assertSame('30 min', $card['duration']);
        $this->assertSame('fr-FR', $card['languagecode']);
        $this->assertSame('FR', $card['language']);
        $this->assertSame('API-001', $card['referencecode']);
    }

    public function test_type_class_normalizes_enum(): void {
        $this->assertSame('blendedx', course_card_formatter::type_class('BLENDEDX'));
        $this->assertSame('learningchannel', course_card_formatter::type_class('LEARNING_CHANNEL'));
    }

    public function test_type_label_uses_language_string(): void {
        $this->assertSame(get_string('type_elearning', 'local_ckls'), course_card_formatter::type_label('ELEARNING'));
    }

    public function test_type_label_falls_back_to_raw_type_without_debugging(): void {
        $this->assertSame('VIRTUAL_REALITY', course_card_formatter::type_label('VIRTUAL_REALITY'));
        $this->assertDebuggingNotCalled();
    }

    public function test_default_variant_shows_full_description(): void {
        $this->resetAfterTest();

        $longplain = str_repeat('Word ', 50);
        $course = (object) [
            'title' => 'Long description course',
            'description' => '<p>' . $longplain . '</p>',
            'descriptionexcerpt' => null,
        ];

        $card = course_card_formatter::from_db_record($course, ['variant' => 'default']);

        $this->assertTrue($card['showfulldescription']);
        $this->assertTrue($card['hasdescription']);
        $this->assertStringContainsString('Word Word Word', $card['descriptionfull']);
        $this->assertStringNotContainsString('…', $card['descriptionfull']);
    }

    public function test_compact_variant_uses_excerpt_for_hasdescription(): void {
        $this->resetAfterTest();

        $course = (object) [
            'title' => 'Compact course',
            'description' => '<p>Only excerpt path.</p>',
            'descriptionexcerpt' => 'Only excerpt path.',
        ];

        $card = course_card_formatter::from_db_record($course, ['variant' => 'compact']);

        $this->assertFalse($card['showfulldescription']);
        $this->assertTrue($card['hasdescription']);
    }
}

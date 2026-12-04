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
 * Tests for language display.
 *
 * @covers \local_ckls\output\course_card_formatter::format_language_display
 * @covers \local_ckls\output\course_card_formatter::format_languages_display
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class language_display_test extends \advanced_testcase {
    public function test_format_language_display_en_us(): void {
        $this->resetAfterTest();

        $result = course_card_formatter::format_language_display('en-US');

        $this->assertTrue($result['haslanguage']);
        $this->assertSame('en-US', $result['languagecode']);
        $this->assertSame('EN', $result['languageshort']);
        $this->assertNotEmpty($result['languagelabel']);
        $this->assertStringContainsString('English', $result['languagelabel']);
    }

    public function test_format_language_display_en_gb(): void {
        $this->resetAfterTest();

        $result = course_card_formatter::format_language_display('en-GB');

        $this->assertTrue($result['haslanguage']);
        $this->assertSame('en-GB', $result['languagecode']);
        $this->assertSame('EN', $result['languageshort']);
        $this->assertNotEmpty($result['languagelabel']);
    }

    public function test_format_language_display_empty(): void {
        $result = course_card_formatter::format_language_display('');

        $this->assertFalse($result['haslanguage']);
        $this->assertSame('', $result['languagecode']);
        $this->assertSame('', $result['languageshort']);
        $this->assertSame('', $result['languagelabel']);
    }

    public function test_format_languages_display_multiple_chips(): void {
        $this->resetAfterTest();

        $result = course_card_formatter::format_languages_display(['en-US', 'fr-FR']);

        $this->assertTrue($result['haslanguage']);
        $this->assertTrue($result['haslanguagechips']);
        $this->assertTrue($result['hasmultiplelanguages']);
        $this->assertCount(2, $result['languagechips']);
        $this->assertSame('en-US', $result['languagecode']);
    }

    public function test_format_languages_display_merges_regional_variants(): void {
        $this->resetAfterTest();

        $result = course_card_formatter::format_languages_display(['en-US', 'de-DE', 'en-GB']);

        $this->assertSame(['EN', 'DE'], array_column($result['languagechips'], 'languageshort'));
        $this->assertStringContainsString(', ', $result['languagechips'][0]['languagelabel']);
    }

    public function test_format_languages_display_compact_overflow(): void {
        $this->resetAfterTest();

        $result = course_card_formatter::format_languages_display(
            ['en-US', 'fr-FR', 'es-ES', 'de-DE'],
            ['variant' => 'compact']
        );

        $this->assertCount(3, $result['languagechips']);
        $this->assertSame(1, $result['languagechipsoverflow']);
        $this->assertNotEmpty($result['languagechipstooltip']);
    }
}

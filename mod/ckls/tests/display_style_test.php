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

/**
 * Tests for display style.
 *
 * @covers ::ckls_display_style_to_variant
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class display_style_test extends \advanced_testcase {
    public function test_display_style_to_variant(): void {
        $this->assertSame('default', ckls_display_style_to_variant(CKLS_DISPLAY_DEFAULT));
        $this->assertSame('horizontal', ckls_display_style_to_variant(CKLS_DISPLAY_HORIZONTAL));
        $this->assertSame('compact', ckls_display_style_to_variant(CKLS_DISPLAY_COMPACT));
        $this->assertSame('link', ckls_display_style_to_variant(CKLS_DISPLAY_LINK));
        $this->assertSame('default', ckls_display_style_to_variant(999));
    }

    public function test_get_display_styles_returns_all_options(): void {
        $styles = ckls_get_display_styles();
        $this->assertCount(4, $styles);
        $this->assertArrayHasKey(CKLS_DISPLAY_DEFAULT, $styles);
        $this->assertArrayHasKey(CKLS_DISPLAY_HORIZONTAL, $styles);
        $this->assertArrayHasKey(CKLS_DISPLAY_COMPACT, $styles);
        $this->assertArrayHasKey(CKLS_DISPLAY_LINK, $styles);
    }

    public function test_link_display_style_hides_card_on_coursepage(): void {
        $instance = (object) [
            'displaystyle' => CKLS_DISPLAY_LINK,
            'showoncoursepage' => 1,
        ];
        $this->assertFalse(mod_ckls_instance_shows_card_on_coursepage($instance));
        $this->assertFalse(mod_ckls_preview_shows_card(CKLS_DISPLAY_LINK, 1));
    }

    public function test_mod_ckls_sync_activity_name_requires_session(): void {
        $this->expectException(\moodle_exception::class);
        mod_ckls_sync_activity_name((object) ['ckls_sessionid' => 0]);
    }
}

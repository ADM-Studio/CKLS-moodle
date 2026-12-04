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

use local_ckls\output\renderer;
use mod_ckls\output\activity_card_builder;

/**
 * Tests for open in new tab.
 *
 * @covers \local_ckls\output\renderer::prepare_card_context
 * @covers \mod_ckls\output\activity_card_builder::build
 * @covers ::mod_ckls_build_card_cta_options
 * @covers ::mod_ckls_instance_openinnewtab
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class open_in_new_tab_test extends \advanced_testcase {
    public function test_prepare_card_context_adds_target_blank_when_enabled(): void {
        $context = renderer::prepare_card_context([
            'variant' => 'horizontal',
            'showcta' => true,
            'ctaurl' => 'https://example.com/launch',
            'ctalabel' => 'Access training',
            'openinnewtab' => true,
        ]);

        $this->assertStringContainsString('target="_blank"', $context['ctahtml']);
        $this->assertStringContainsString('rel="noopener noreferrer"', $context['ctahtml']);
    }

    public function test_prepare_card_context_omits_target_blank_when_disabled(): void {
        $context = renderer::prepare_card_context([
            'variant' => 'horizontal',
            'showcta' => true,
            'ctaurl' => 'https://example.com/view',
            'ctalabel' => 'Access training',
            'openinnewtab' => false,
        ]);

        $this->assertStringNotContainsString('target="_blank"', $context['ctahtml']);
    }

    public function test_build_card_cta_options_uses_launch_url_when_open_in_new_tab(): void {
        $instance = (object) [
            'openinnewtab' => 1,
            'displaystyle' => CKLS_DISPLAY_HORIZONTAL,
        ];

        $options = mod_ckls_build_card_cta_options($instance, 42, 99);

        $this->assertTrue($options['openinnewtab']);
        $this->assertStringContainsString('/local/ckls/launch.php', $options['ctaurl']);
        $this->assertStringContainsString('sessionid=42', $options['ctaurl']);
        $this->assertStringContainsString('cmid=99', $options['ctaurl']);
    }

    public function test_build_card_cta_options_uses_view_url_when_same_tab(): void {
        $instance = (object) [
            'openinnewtab' => 0,
            'displaystyle' => CKLS_DISPLAY_HORIZONTAL,
        ];

        $options = mod_ckls_build_card_cta_options($instance, 42, 99);

        $this->assertFalse($options['openinnewtab']);
        $this->assertStringContainsString('/mod/ckls/view.php', $options['ctaurl']);
        $this->assertStringContainsString('id=99', $options['ctaurl']);
    }

    public function test_instance_openinnewtab_helper(): void {
        $this->assertTrue(mod_ckls_instance_openinnewtab((object) ['openinnewtab' => 1]));
        $this->assertFalse(mod_ckls_instance_openinnewtab((object) ['openinnewtab' => 0]));
        $this->assertFalse(mod_ckls_instance_openinnewtab((object) []));
    }

    public function test_activity_card_builder_adds_target_blank_when_open_in_new_tab(): void {
        global $DB;
        $this->resetAfterTest();

        $now = time();
        $localcourseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 920,
            'ckls_uuid' => 'COURSE-UUID-920',
            'title' => 'New tab course',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 921,
            'ckls_uuid' => 'SESSION-UUID-921',
            'courseid' => $localcourseid,
            'course_ckls_id' => 920,
            'title' => 'New tab course',
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $session = $DB->get_record('local_ckls_session', ['id' => $sessionid], '*', MUST_EXIST);
        $cklscourse = $DB->get_record('local_ckls_course', ['id' => $localcourseid], '*', MUST_EXIST);
        $instance = (object) [
            'openinnewtab' => 1,
            'displaystyle' => CKLS_DISPLAY_HORIZONTAL,
            'ckls_sessionid' => $sessionid,
        ];

        $context = activity_card_builder::build($instance, $session, $cklscourse, array_merge(
            mod_ckls_build_card_cta_options($instance, (int) $sessionid, 55),
            ['showcta' => true]
        ));

        $this->assertStringContainsString('target="_blank"', $context['ctahtml']);
        $this->assertStringContainsString('rel="noopener noreferrer"', $context['ctahtml']);
    }
}

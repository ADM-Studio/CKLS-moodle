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
 * Tests for form preview.
 *
 * @covers ::mod_ckls_render_form_preview_card_html
 * @covers ::mod_ckls_render_form_preview_html
 * @covers ::mod_ckls_render_form_preview_link_html
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class form_preview_test extends \advanced_testcase {
    /**
     * Create a local course and session.
     *
     * @return int
     */
    private function seed_session(): int {
        global $DB;

        $now = time();
        $description = '<p>' . str_repeat('Preview word ', 30) . '</p>';
        $courseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 940,
            'ckls_uuid' => 'COURSE-UUID-940',
            'title' => 'Form preview course',
            'type' => 'BLENDEDX',
            'durationtext' => '35 min',
            'languagecode' => 'en-US',
            'referencecode' => 'FRM-940',
            'description' => $description,
            'descriptionexcerpt' => \local_ckls\output\course_card_formatter::compute_description_excerpt($description),
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = (int) $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 941,
            'ckls_uuid' => 'SESSION-UUID-941',
            'courseid' => $courseid,
            'course_ckls_id' => 940,
            'title' => 'Form preview course',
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

        $DB->insert_record('local_ckls_session_language', (object) [
            'sessionid' => $sessionid,
            'languagecode' => 'en-US',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        return $sessionid;
    }

    public function test_form_preview_renders_horizontal_card_with_disabled_cta(): void {
        $this->resetAfterTest();
        $sessionid = $this->seed_session();

        $html = mod_ckls_render_form_preview_card_html($sessionid, CKLS_DISPLAY_HORIZONTAL);

        $this->assertStringContainsString('local-ckls-card', $html);
        $this->assertStringContainsString('local-ckls-card--horizontal', $html);
        $this->assertStringContainsString('local-ckls-activity-oncourse', $html);
        $this->assertStringContainsString('Form preview course', $html);
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringNotContainsString('ONGOING', $html);
    }

    public function test_form_preview_respects_display_style(): void {
        $this->resetAfterTest();
        $sessionid = $this->seed_session();

        $compact = mod_ckls_render_form_preview_card_html($sessionid, CKLS_DISPLAY_COMPACT);
        $this->assertStringContainsString('local-ckls-card--compact', $compact);

        $vertical = mod_ckls_render_form_preview_card_html($sessionid, CKLS_DISPLAY_DEFAULT);
        $this->assertStringContainsString('local-ckls-card--default', $vertical);
    }

    public function test_form_preview_horizontal_shows_full_description(): void {
        $this->resetAfterTest();
        $sessionid = $this->seed_session();

        $html = mod_ckls_render_form_preview_card_html($sessionid, CKLS_DISPLAY_HORIZONTAL);

        $this->assertStringContainsString('Preview word Preview word Preview word Preview word Preview word', $html);
        $this->assertStringNotContainsString('Preview wo…', $html);
    }

    public function test_form_preview_shows_session_language_chip(): void {
        $this->resetAfterTest();
        $sessionid = $this->seed_session();

        $html = mod_ckls_render_form_preview_card_html($sessionid, CKLS_DISPLAY_DEFAULT);

        $this->assertStringContainsString('local-ckls-chip--language', $html);
        $this->assertStringContainsString('>EN<', $html);
    }

    public function test_form_preview_link_only_renders_activity_link(): void {
        $this->resetAfterTest();
        $sessionid = $this->seed_session();

        $html = mod_ckls_render_form_preview_html($sessionid, CKLS_DISPLAY_LINK, 1, 'My training link');

        $this->assertStringContainsString('local-ckls-preview-link', $html);
        $this->assertStringContainsString('My training link', $html);
        $this->assertStringNotContainsString('local-ckls-card', $html);
    }
}

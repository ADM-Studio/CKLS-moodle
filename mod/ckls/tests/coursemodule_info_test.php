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
 * Tests for coursemodule info.
 *
 * @covers ::ckls_get_coursemodule_info
 * @covers ::ckls_cm_info_view
 * @covers ::ckls_cm_info_dynamic
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class coursemodule_info_test extends \advanced_testcase {
    /**
     * Create a course with a linked CKLS activity.
     *
     * @return array
     */
    private function seed_linked_activity(): array {
        global $DB;

        $now = time();
        $localcourseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 830,
            'ckls_uuid' => 'COURSE-UUID-830',
            'title' => 'Embedded training card',
            'type' => 'BLENDEDX',
            'durationtext' => '1h',
            'languagecode' => 'en-GB',
            'referencecode' => 'EMB-001',
            'description' => '<p>Embedded description.</p>',
            'descriptionexcerpt' => 'Embedded description.',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 831,
            'ckls_uuid' => 'SESSION-UUID-831',
            'courseid' => $localcourseid,
            'course_ckls_id' => 830,
            'title' => 'Embedded training card',
            'status' => 'ONGOING',
            'startat' => $now,
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $moodlecourse = $this->getDataGenerator()->create_course();
        $ckls = $this->getDataGenerator()->create_module('ckls', [
            'course' => $moodlecourse->id,
            'name' => 'Embedded training card',
            'ckls_sessionid' => $sessionid,
            'showoncoursepage' => 1,
            'displaystyle' => CKLS_DISPLAY_DEFAULT,
        ]);

        return [
            'ckls' => $ckls,
            'course' => $moodlecourse,
        ];
    }

    public function test_coursemodule_info_renders_unified_card_when_enabled(): void {
        $this->resetAfterTest();
        $data = $this->seed_linked_activity();

        $coursemodule = get_coursemodule_from_id('ckls', $data['ckls']->cmid, 0, false, MUST_EXIST);
        $info = ckls_get_coursemodule_info($coursemodule);

        $this->assertNotEmpty($info->customdata);
        $showoncoursepage = is_array($info->customdata)
            ? ($info->customdata['showoncoursepage'] ?? null)
            : ($info->customdata->showoncoursepage ?? null);
        $this->assertSame(1, $showoncoursepage);
        $this->assertEmpty($info->content);
        $this->assertSame('Embedded training card', $info->name);

        $this->setAdminUser();
        $modinfo = get_fast_modinfo($data['course']->id);
        $cm = $modinfo->get_cm($data['ckls']->cmid);
        $content = $cm->get_formatted_content(['noclean' => true]);

        $this->assertStringContainsString('local-ckls-card', $content);
        $this->assertStringContainsString('Embedded training card', $content);
        $this->assertStringContainsString('local-ckls-activity-oncourse', $content);
        $this->assertStringContainsString('local-ckls-coursepage-inline', $cm->extraclasses);
        $this->assertStringContainsString('data-ckls-inline', $cm->extraclasses);
    }

    public function test_coursemodule_info_omits_card_when_link_display_style(): void {
        global $DB;
        $this->resetAfterTest();
        $data = $this->seed_linked_activity();

        $DB->set_field('ckls', 'displaystyle', CKLS_DISPLAY_LINK, ['id' => $data['ckls']->id]);
        rebuild_course_cache($data['course']->id);

        $this->setAdminUser();
        $modinfo = get_fast_modinfo($data['course']->id);
        $cm = $modinfo->get_cm($data['ckls']->cmid);
        $content = $cm->get_formatted_content(['noclean' => true]);

        $this->assertEmpty($content);
        $this->assertStringNotContainsString('local-ckls-coursepage-inline', $cm->extraclasses);
    }

    public function test_coursemodule_info_omits_card_when_disabled(): void {
        global $DB;
        $this->resetAfterTest();
        $data = $this->seed_linked_activity();

        $DB->set_field('ckls', 'showoncoursepage', 0, ['id' => $data['ckls']->id]);
        rebuild_course_cache($data['course']->id);

        $coursemodule = get_coursemodule_from_id('ckls', $data['ckls']->cmid, 0, false, MUST_EXIST);
        $coursemodule->showoncoursepage = 0;
        $instance = $DB->get_record('ckls', ['id' => $coursemodule->instance], '*', MUST_EXIST);
        $instance->showoncoursepage = 0;

        $info = ckls_get_coursemodule_info($coursemodule);

        $this->assertEmpty($info->content);
    }
}

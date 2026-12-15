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

global $CFG;
require_once(__DIR__ . '/../../../course/moodleform_mod.php');
require_once(__DIR__ . '/../mod_form.php');

/**
 * Tests for mod form validation.
 *
 * @covers \mod_ckls_mod_form::validation
 * @covers \mod_ckls_mod_form::definition
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_form_validation_test extends \advanced_testcase {
    public function test_validation_reports_missing_session_on_catalogpicker(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $PAGE->set_course($course);
        [, , $cw, $cm, $data] = prepare_new_moduleinfo_data($course, 'ckls', 0);
        $form = new \mod_ckls_mod_form($data, $cw->section, $cm, $course);
        $errors = $form->validation(['ckls_sessionid' => 0], []);

        $this->assertArrayHasKey('catalogpicker', $errors);
        $this->assertArrayNotHasKey('displaystyle', $errors);
    }

    public function test_edit_form_opens_in_edit_mode_with_linked_session(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $now = time();
        $localcourseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 960,
            'ckls_uuid' => 'COURSE-UUID-960',
            'title' => 'Edit form course',
            'type' => 'ELEARNING',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $sessionid = (int) $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 961,
            'ckls_uuid' => 'SESSION-UUID-961',
            'courseid' => $localcourseid,
            'course_ckls_id' => 960,
            'title' => 'Edit form cohort',
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $course = $this->getDataGenerator()->create_course();
        $ckls = $this->getDataGenerator()->create_module('ckls', [
            'course' => $course->id,
            'name' => 'Edit form course',
            'ckls_sessionid' => $sessionid,
            'displaystyle' => CKLS_DISPLAY_COMPACT,
        ]);
        $PAGE->set_course($course);
        $PAGE->set_url('/course/modedit.php', ['update' => $ckls->cmid]);
        [$cm, , , $data, $cw] = get_moduleinfo_data(get_coursemodule_from_id('ckls', $ckls->cmid), $course);

        $form = new \mod_ckls_mod_form($data, $cw->section, $cm, $course);
        $html = $form->render();

        $this->assertStringContainsString('data-edit-mode="1"', $html);
        $this->assertStringContainsString('data-session-id="' . $sessionid . '"', $html);
        $this->assertStringContainsString('data-display-style="' . CKLS_DISPLAY_COMPACT . '"', $html);
        $this->assertStringContainsString('local-ckls-card--compact', $html);
        $this->assertDebuggingNotCalled();
    }
}

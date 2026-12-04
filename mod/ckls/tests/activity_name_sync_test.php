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

use mod_ckls\sync\activity_name_sync;

/**
 * Tests for activity name sync.
 *
 * @covers \mod_ckls\sync\activity_name_sync
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_name_sync_test extends \advanced_testcase {
    public function test_sync_updates_linked_activity_name(): void {
        global $DB;
        $this->resetAfterTest();

        if (!$DB->get_manager()->table_exists('ckls')) {
            $this->markTestSkipped('mod_ckls not installed');
        }

        $now = time();
        $localcourseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 820,
            'ckls_uuid' => 'COURSE-UUID-820',
            'title' => 'Updated CKLS title',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 821,
            'ckls_uuid' => 'SESSION-UUID-821',
            'courseid' => $localcourseid,
            'course_ckls_id' => 820,
            'title' => 'Session',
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
            'name' => 'Old manual name',
            'ckls_sessionid' => $sessionid,
            'showoncoursepage' => 1,
        ]);

        activity_name_sync::sync_for_local_course((int) $localcourseid);

        $instance = $DB->get_record('ckls', ['id' => $ckls->id], '*', MUST_EXIST);
        $this->assertSame('Updated CKLS title', $instance->name);
    }

    public function test_mod_ckls_sync_activity_name_resolves_course_title(): void {
        global $DB;
        $this->resetAfterTest();

        $now = time();
        $localcourseid = $DB->insert_record('local_ckls_course', (object) [
            'ckls_id' => 822,
            'ckls_uuid' => 'COURSE-UUID-822',
            'title' => 'Sync helper title',
            'status' => 'PUBLISHED',
            'syncedat' => $now,
            'visible' => 0,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $sessionid = $DB->insert_record('local_ckls_session', (object) [
            'ckls_id' => 823,
            'ckls_uuid' => 'SESSION-UUID-823',
            'courseid' => $localcourseid,
            'course_ckls_id' => 822,
            'title' => 'Session',
            'syncedat' => $now,
            'visible' => 1,
            'published_catalog' => 1,
            'stale' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $name = mod_ckls_sync_activity_name((object) ['ckls_sessionid' => $sessionid]);
        $this->assertSame('Sync helper title', $name);
    }
}

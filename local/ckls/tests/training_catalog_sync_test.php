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

use local_ckls\api\endpoints;
use local_ckls\api\id_resolver;
use local_ckls\api\v1_client;
use local_ckls\api\v2_client;
use local_ckls\import\course_importer;
use local_ckls\sync\sync_progress;
use local_ckls\sync\training_catalog_sync;

/**
 * Tests for the full catalogue sync.
 *
 * @covers \local_ckls\sync\training_catalog_sync
 * @covers \local_ckls\sync\sync_progress
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class training_catalog_sync_test extends \advanced_testcase {
    /** @var array<int, array> CKLS training courses returned by the mock. */
    private array $courses = [];

    /** @var array<int, array> CKLS training sessions returned by the mock. */
    private array $sessions = [];

    /** @var int Number of translation requests made. */
    private int $translationcalls = 0;

    /**
     * Build a training course payload.
     *
     * @param int $id
     * @param string $title
     * @return array
     */
    private function course(int $id, string $title): array {
        return [
            'id' => $id,
            'uuid' => sprintf('00000000-0000-0000-0000-%012d', $id),
            'title' => $title,
            'description' => 'About ' . $title,
            'referenceCode' => 'REF' . $id,
            'type' => 'ELEARNING',
            'status' => 'PUBLISHED',
            'languageCode' => 'en-US',
            'modifiedAt' => '2026-01-01T00:00:00+00:00',
        ];
    }

    /**
     * Build a training session payload.
     *
     * @param int $id
     * @param int $courseid
     * @param string $modifiedat
     * @return array
     */
    private function session(int $id, int $courseid, string $modifiedat = '2026-01-01T00:00:00+00:00'): array {
        return [
            'id' => $id,
            'uuid' => sprintf('10000000-0000-0000-0000-%012d', $id),
            'title' => 'Session ' . $id,
            'status' => 'ONGOING',
            'languageCode' => 'en-US',
            'startAt' => '2026-02-01T00:00:00+00:00',
            'modifiedAt' => $modifiedat,
            'trainingCourse' => ['_links' => ['self' => ['href' => 'https://api.example/v2/training-courses/' . $courseid]]],
        ];
    }

    /**
     * Sync runner backed by a v2 client that serves $this->courses and $this->sessions.
     *
     * @return training_catalog_sync
     */
    private function make_sync(): training_catalog_sync {
        $v2 = $this->createMock(v2_client::class);
        $v2->method('get_page')->willReturnCallback(function (string $path, int $offset, int $size): array {
            $items = $path === endpoints::TRAINING_COURSE ? $this->courses : $this->sessions;
            return ['items' => array_slice($items, $offset, $size), 'count' => count($items)];
        });
        $v2->method('get_session_translations')->willReturnCallback(function (): array {
            $this->translationcalls++;
            return [['languageCode' => 'fr-FR']];
        });
        $importer = new course_importer(
            $this->createMock(v1_client::class),
            $v2,
            $this->createMock(id_resolver::class)
        );
        return new training_catalog_sync($v2, $importer);
    }

    public function test_imports_courses_sessions_and_languages(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        for ($i = 1; $i <= 150; $i++) {
            $this->courses[] = $this->course($i, 'Course ' . $i);
        }
        $this->sessions = [$this->session(1001, 1), $this->session(1002, 1), $this->session(1003, 150),
            $this->session(1004, 999)];

        $result = $this->make_sync()->execute();

        $this->assertTrue($result->success);
        $this->assertSame(150, $result->courses_synced);
        $this->assertSame(3, $result->sessions_synced, 'Sessions of unknown courses are skipped');
        $this->assertSame(150, $DB->count_records('local_ckls_course', ['stale' => 0, 'visible' => 0]));

        $course = $DB->get_record('local_ckls_course', ['ckls_id' => 1]);
        $this->assertSame(2, $DB->count_records('local_ckls_session', ['courseid' => $course->id]));

        $session = $DB->get_record('local_ckls_session', ['ckls_id' => 1001]);
        $this->assertGreaterThan(0, (int) $session->languagessyncedat);
        $this->assertSame(['en-US', 'fr-FR'], local_ckls_get_session_language_codes((int) $session->id));
        $this->assertSame(3, $this->translationcalls);

        $this->assertFalse(sync_progress::snapshot()['in_progress']);
        $this->assertEquals(1, $DB->count_records('local_ckls_sync_log', ['success' => 1]));
    }

    public function test_resync_only_fetches_changed_sessions_and_flags_removed_items(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->courses = [$this->course(1, 'Kept'), $this->course(2, 'Removed later')];
        $this->sessions = [$this->session(1001, 1), $this->session(1002, 1), $this->session(1003, 2)];
        $this->make_sync()->execute();
        $this->assertSame(3, $this->translationcalls);

        $this->translationcalls = 0;
        $this->courses = [$this->course(1, 'Kept')];
        $this->sessions = [$this->session(1001, 1), $this->session(1002, 1, '2026-03-01T00:00:00+00:00')];
        $result = $this->make_sync()->execute();

        $this->assertTrue($result->success);
        $this->assertSame(1, $this->translationcalls, 'Only the modified session is looked up again');
        $this->assertEquals(1, $DB->get_field('local_ckls_course', 'stale', ['ckls_id' => 2]));
        $this->assertEquals(1, $DB->get_field('local_ckls_session', 'stale', ['ckls_id' => 1003]));
        $this->assertEquals(0, $DB->get_field('local_ckls_session', 'stale', ['ckls_id' => 1001]));
    }

    public function test_sync_status_is_valid_before_the_first_sync(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        sync_progress::start();
        $status = \core_external\external_api::clean_returnvalue(
            \local_ckls\external\api::get_sync_status_returns(),
            \local_ckls\external\api::get_sync_status()
        );

        $this->assertTrue($status['in_progress']);
        $this->assertSame(sync_progress::PHASE_COURSES, $status['phase']);
        $this->assertArrayNotHasKey('last_log', $status);
    }

    public function test_stale_progress_is_cleared(): void {
        $this->resetAfterTest();

        sync_progress::start();
        $this->assertTrue(sync_progress::snapshot()['in_progress']);

        set_config('sync_heartbeat', time() - sync_progress::HEARTBEAT_TIMEOUT - 1, 'local_ckls');
        $this->assertFalse(sync_progress::snapshot()['in_progress']);
    }
}

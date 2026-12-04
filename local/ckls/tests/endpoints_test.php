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

/**
 * Tests for endpoints.
 *
 * @covers \local_ckls\api\endpoints
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class endpoints_test extends \advanced_testcase {
    public function test_extract_id_from_link(): void {
        $this->assertEquals(
            322,
            \local_ckls\api\endpoints::extract_id_from_link('https://api.crossknowledge.com/v2/training-courses/322')
        );
        $this->assertEquals(
            42,
            \local_ckls\api\endpoints::extract_id_from_link('/v2/training-courses/42/')
        );
    }

    public function test_map_v1_status_and_type(): void {
        $this->assertEquals('PUBLISHED', \local_ckls\api\endpoints::map_v1_status('P'));
        $this->assertEquals('BLENDEDX', \local_ckls\api\endpoints::map_v1_type('blendedx'));
    }

    public function test_extract_course_id_from_session(): void {
        $session = [
            'trainingCourse' => ['id' => 99],
        ];
        $this->assertEquals(99, \local_ckls\api\endpoints::extract_course_id_from_session($session));
    }
}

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

use local_ckls\admin\setting_connection_check;
use local_ckls\external\api;

/**
 * Tests for the CKLS connection check.
 *
 * @covers \local_ckls\admin\setting_connection_check
 * @covers \local_ckls\external\api::test_connection
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class connection_check_test extends \advanced_testcase {
    public function test_credentials_updated_clears_tokens_and_flags_check(): void {
        $this->resetAfterTest();
        set_config('access_token', 'old-token', 'local_ckls');
        set_config('refresh_token', 'old-refresh', 'local_ckls');
        set_config('token_expires', time() + 3600, 'local_ckls');

        setting_connection_check::credentials_updated('s_local_ckls_jwt_password');

        $this->assertFalse(get_config('local_ckls', 'access_token'));
        $this->assertFalse(get_config('local_ckls', 'refresh_token'));
        $this->assertEquals(1, get_config('local_ckls', setting_connection_check::PENDING_FLAG));
    }

    public function test_test_connection_reports_failure_without_throwing(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config(setting_connection_check::PENDING_FLAG, 1, 'local_ckls');

        $result = api::test_connection();
        $result = \core_external\external_api::clean_returnvalue(api::test_connection_returns(), $result);

        $this->assertFalse($result['success']);
        $this->assertSame('CKLS credentials are not configured.', $result['message']);
        $this->assertFalse($result['syncactive']);
        $this->assertFalse(get_config('local_ckls', setting_connection_check::PENDING_FLAG));
    }

    public function test_test_connection_reports_active_sync(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        \core\task\manager::queue_adhoc_task(new task\sync_courses_adhoc(), true);

        $result = api::test_connection();

        $this->assertTrue($result['syncactive']);
    }

    public function test_setting_renders_check_button(): void {
        $this->resetAfterTest();

        $html = (new setting_connection_check())->output_html(true);

        $this->assertStringContainsString('local-ckls-connection-check', $html);
        $this->assertStringContainsString('data-action="test-connection"', $html);
    }
}

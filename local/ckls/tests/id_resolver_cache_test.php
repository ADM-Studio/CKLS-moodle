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
 * Tests for id resolver cache.
 *
 * @covers \local_ckls\api\id_resolver
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class id_resolver_cache_test extends \advanced_testcase {
    public function test_cache_keys_are_simple(): void {
        $resolver = new \local_ckls\api\id_resolver();
        $method = new \ReflectionMethod($resolver, 'cache_key');
        $method->setAccessible(true);

        $uuid = 'D871A72B-FBBF-CA45-00DA-48C79DE15750';
        $key = $method->invoke($resolver, 'session', $uuid);

        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9_]+$/', $key);
        $this->assertSame('session_D871A72BFBBFCA4500DA48C79DE15750', $key);
    }
}

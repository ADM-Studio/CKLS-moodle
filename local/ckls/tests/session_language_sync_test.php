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

use local_ckls\sync\session_language_sync;

/**
 * Tests for session language sync.
 *
 * @covers \local_ckls\sync\session_language_sync
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class session_language_sync_test extends \advanced_testcase {
    public function test_collect_language_codes_primary_first_and_deduped(): void {
        $codes = session_language_sync::collect_language_codes(
            ['languageCode' => 'en-US'],
            [
                ['languageCode' => 'fr-FR'],
                ['languageCode' => 'en-US'],
                ['languageCode' => 'es-ES'],
            ]
        );

        $this->assertSame(['en-US', 'fr-FR', 'es-ES'], $codes);
    }

    public function test_collect_language_codes_translations_only(): void {
        $codes = session_language_sync::collect_language_codes(
            [],
            [['languageCode' => 'de-DE']]
        );

        $this->assertSame(['de-DE'], $codes);
    }
}

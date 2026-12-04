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

namespace local_ckls\sync;

use local_ckls\api\v2_client;

/**
 * Syncs the language codes available for a CKLS session.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class session_language_sync {
    /**
     * Collect unique language codes (primary first) from v2 session + translations.
     *
     * @param array<string, mixed> $v2session
     * @param array<int, array<string, mixed>> $translationitems
     * @return array<int, string>
     */
    public static function collect_language_codes(array $v2session, array $translationitems): array {
        $codes = [];
        $primary = trim((string) ($v2session['languageCode'] ?? ''));
        if ($primary !== '') {
            $codes[] = $primary;
        }

        foreach ($translationitems as $item) {
            $code = trim((string) ($item['languageCode'] ?? ''));
            if ($code !== '') {
                $codes[] = $code;
            }
        }

        $unique = [];
        foreach ($codes as $code) {
            if (!in_array($code, $unique, true)) {
                $unique[] = $code;
            }
        }

        return $unique;
    }

    /**
     * Fetch translations and persist language rows for a local session.
     *
     * @param int $localsessionid
     * @param int $cklssessionid
     * @param array|null $v2session
     * @param v2_client|null $v2
     * @return void
     */
    public static function sync_for_session(
        int $localsessionid,
        int $cklssessionid,
        ?array $v2session = null,
        ?v2_client $v2 = null
    ): void {
        global $DB;

        $v2 = $v2 ?? new v2_client();
        if ($v2session === null) {
            $v2session = $v2->get_training_session($cklssessionid);
        }

        $items = $v2->get_session_translations($cklssessionid);
        self::store_codes($localsessionid, self::collect_language_codes($v2session, $items));
        $DB->set_field('local_ckls_session', 'languagessyncedat', time(), ['id' => $localsessionid]);
    }

    /**
     * Replace the language rows of a local session.
     *
     * @param int $localsessionid
     * @param array<int, string> $codes Primary language first
     * @return void
     */
    public static function store_codes(int $localsessionid, array $codes): void {
        global $DB;

        $now = time();
        $DB->delete_records('local_ckls_session_language', ['sessionid' => $localsessionid]);

        foreach ($codes as $code) {
            $DB->insert_record('local_ckls_session_language', (object) [
                'sessionid' => $localsessionid,
                'languagecode' => \core_text::substr($code, 0, 10),
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        if (!empty($codes)) {
            $DB->set_field('local_ckls_session', 'languagecode', \core_text::substr($codes[0], 0, 10), ['id' => $localsessionid]);
        }
    }

    /**
     * Resolve language codes for preview without persisting.
     *
     * @param array<string, mixed> $v2session
     * @param v2_client|null $v2
     * @return array<int, string>
     */
    public static function resolve_codes_for_preview(array $v2session, ?v2_client $v2 = null): array {
        $cklssessionid = (int) ($v2session['id'] ?? 0);
        if ($cklssessionid <= 0) {
            $primary = trim((string) ($v2session['languageCode'] ?? ''));
            return $primary !== '' ? [$primary] : [];
        }

        $v2 = $v2 ?? new v2_client();
        $items = $v2->get_session_translations($cklssessionid);
        return self::collect_language_codes($v2session, $items);
    }
}

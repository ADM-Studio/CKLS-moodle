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

namespace local_ckls\launch;

/**
 * Decides whether a user may launch a CKLS session.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class launch_gate {
    /**
     * Determine if a user may launch a CKLS session.
     *
     * @param \stdClass $session
     * @param \stdClass $course
     * @param int $userid
     * @param \context|null $context
     * @return bool
     */
    public static function can_launch(\stdClass $session, \stdClass $course, int $userid, ?\context $context = null): bool {
        global $DB;

        if ($session->stale || $course->stale) {
            return false;
        }

        if (!empty($session->published_catalog)) {
            return true;
        }

        // Allow launch via mod_ckls activity enrollment.
        $publishrecords = $DB->get_records('local_ckls_session_publish', [
            'sessionid' => $session->id,
            'target' => 'mod',
        ]);
        foreach ($publishrecords as $pub) {
            if (empty($pub->cmid)) {
                continue;
            }
            $cm = get_coursemodule_from_id('ckls', $pub->cmid, 0, false, IGNORE_MISSING);
            if (!$cm) {
                continue;
            }
            $modcontext = \context_module::instance($cm->id);
            if (has_capability('mod/ckls:view', $modcontext, $userid)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve launch source label for logging.
     *
     * @param \stdClass $session
     * @param int $userid
     * @return string
     */
    public static function resolve_source(\stdClass $session, int $userid): string {
        global $DB;

        if (!empty($session->published_catalog)) {
            return 'catalog';
        }

        $publishrecords = $DB->get_records('local_ckls_session_publish', [
            'sessionid' => $session->id,
            'target' => 'mod',
        ]);
        foreach ($publishrecords as $pub) {
            if (empty($pub->cmid)) {
                continue;
            }
            $cm = get_coursemodule_from_id('ckls', $pub->cmid, 0, false, IGNORE_MISSING);
            if ($cm) {
                $modcontext = \context_module::instance($cm->id);
                if (has_capability('mod/ckls:view', $modcontext, $userid)) {
                    return 'mod';
                }
            }
        }

        return 'unknown';
    }
}

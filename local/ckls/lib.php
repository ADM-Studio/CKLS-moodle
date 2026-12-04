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

/**
 * Library functions for local_ckls.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Build a normalized course card context for templates and APIs.
 *
 * @param \stdClass $course local_ckls_course record
 * @param array $options variant, showcta, ctaurl, ctalabel, extraclass
 * @return array<string, mixed>
 */
function local_ckls_build_course_card(\stdClass $course, array $options = []): array {
    return \local_ckls\output\course_card_formatter::from_db_record($course, $options);
}

/**
 * Language codes synced for a local CKLS session (primary first).
 *
 * @param int $sessionid Local session id
 * @return array<int, string>
 */
function local_ckls_get_session_language_codes(int $sessionid): array {
    global $DB;

    $records = $DB->get_records('local_ckls_session_language', ['sessionid' => $sessionid], 'id ASC', 'languagecode');
    $codes = array_values(array_map(fn($r) => $r->languagecode, $records));
    if (!empty($codes)) {
        return $codes;
    }

    $session = $DB->get_record('local_ckls_session', ['id' => $sessionid], 'languagecode', IGNORE_MISSING);
    if ($session && trim((string) $session->languagecode) !== '') {
        return [trim((string) $session->languagecode)];
    }

    return [];
}

/**
 * Add CKLS catalog to global navigation.
 *
 * @param global_navigation $navigation
 * @return void
 */
function local_ckls_extend_navigation(global_navigation $navigation): void {
    global $USER;

    if (!isloggedin() || isguestuser()) {
        return;
    }

    if (!has_capability('local/ckls:viewcatalog', context_system::instance())) {
        return;
    }

    $node = $navigation->add(
        get_string('catalogtitle', 'local_ckls'),
        new moodle_url('/local/ckls/index.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_ckls_catalog',
        new pix_icon('i/open', '')
    );
    $node->showinflatnavigation = true;
}

/**
 * Toggle visibility for a course or session (legacy helper).
 *
 * @param string $table
 * @param int $id
 * @param bool $visible
 * @return bool
 */
function local_ckls_set_visibility(string $table, int $id, bool $visible): bool {
    global $DB;

    $allowed = ['local_ckls_course', 'local_ckls_session'];
    if (!in_array($table, $allowed, true)) {
        return false;
    }

    $record = $DB->get_record($table, ['id' => $id], 'id', MUST_EXIST);
    $record->visible = $visible ? 1 : 0;
    $record->timemodified = time();
    if ($table === 'local_ckls_session') {
        $record->published_catalog = $visible ? 1 : 0;
    }
    return $DB->update_record($table, $record);
}

/**
 * Get courses visible in the global catalog.
 *
 * @return array
 */
function local_ckls_get_visible_courses(): array {
    global $DB;
    $sql = "SELECT DISTINCT c.*
              FROM {local_ckls_course} c
              JOIN {local_ckls_session} s ON s.courseid = c.id
             WHERE s.published_catalog = 1
               AND s.stale = 0
               AND c.stale = 0
               AND c.status = :status
          ORDER BY c.title ASC";
    return $DB->get_records_sql($sql, ['status' => 'PUBLISHED']);
}

/**
 * Get catalog-visible sessions for a course.
 *
 * @param int $courseid Local course id
 * @return array
 */
function local_ckls_get_visible_sessions(int $courseid): array {
    global $DB;
    return $DB->get_records_select(
        'local_ckls_session',
        'courseid = :courseid AND published_catalog = 1 AND stale = 0',
        ['courseid' => $courseid],
        'startat ASC'
    );
}

/**
 * Get published catalog courses and sessions for activity picker.
 *
 * @param string $query Optional search on course title, reference code, or session title
 * @return array{courses: array<int, array>}
 */
function local_ckls_get_published_catalog(string $query = ''): array {
    global $DB;

    $courses = local_ckls_get_visible_courses();
    $query = trim($query);
    $result = [];

    foreach ($courses as $course) {
        $sessions = local_ckls_get_visible_sessions((int) $course->id);
        if (empty($sessions)) {
            continue;
        }

        $coursematch = true;
        $sessionmatch = true;
        if ($query !== '') {
            $like = '%' . $DB->sql_like_escape($query) . '%';
            $coursematch = $DB->record_exists_select(
                'local_ckls_course',
                'id = :id AND (' . $DB->sql_like('title', ':title', false) .
                ' OR ' . $DB->sql_like('referencecode', ':code', false) . ')',
                ['id' => $course->id, 'title' => $like, 'code' => $like]
            );
            $sessionmatch = $DB->record_exists_select(
                'local_ckls_session',
                'courseid = :courseid AND published_catalog = 1 AND stale = 0 AND ' .
                $DB->sql_like('title', ':title', false),
                ['courseid' => $course->id, 'title' => $like]
            );
        }

        if ($query !== '' && !$coursematch && !$sessionmatch) {
            continue;
        }

        $sessiondata = [];
        foreach ($sessions as $session) {
            if ($query !== '' && !$coursematch) {
                $like = '%' . $DB->sql_like_escape($query) . '%';
                if (
                    !$DB->record_exists_select(
                        'local_ckls_session',
                        'id = :id AND ' . $DB->sql_like('title', ':title', false),
                        ['id' => $session->id, 'title' => $like]
                    )
                ) {
                    continue;
                }
            }
            $sessiondata[] = [
                'id' => (int) $session->id,
                'title' => $session->title,
                'status' => $session->status ?? '',
                'startat' => $session->startat ? (int) $session->startat : 0,
            ];
        }

        if (empty($sessiondata)) {
            continue;
        }

        $result[] = [
            'id' => (int) $course->id,
            'title' => $course->title,
            'type' => $course->type ?? '',
            'referencecode' => $course->referencecode ?? '',
            'pictureurl' => $course->pictureurl ?? '',
            'durationtext' => $course->durationtext ?? '',
            'languagecode' => $course->languagecode ?? '',
            'description' => $course->description ?? '',
            'descriptionexcerpt' => $course->descriptionexcerpt ?? '',
            'sessions' => $sessiondata,
        ];
    }

    return ['courses' => $result];
}

/**
 * Ensure a session is published in the catalog and not stale.
 *
 * @param int $sessionid Local session id
 * @return \stdClass Session record
 */
function local_ckls_require_published_session(int $sessionid): \stdClass {
    global $DB;

    $session = $DB->get_record('local_ckls_session', ['id' => $sessionid], '*', MUST_EXIST);
    if (empty($session->published_catalog) || !empty($session->stale)) {
        throw new moodle_exception('error_sessionnotpublished', 'mod_ckls');
    }

    $course = $DB->get_record('local_ckls_course', ['id' => $session->courseid], '*', MUST_EXIST);
    if (!empty($course->stale) || ($course->status ?? '') !== 'PUBLISHED') {
        throw new moodle_exception('error_sessionnotpublished', 'mod_ckls');
    }

    return $session;
}

/**
 * Check if local_ckls plugin is configured.
 *
 * @return bool
 */
function local_ckls_is_configured(): bool {
    return !empty(get_config('local_ckls', 'platform'))
        && !empty(get_config('local_ckls', 'jwt_login'));
}

/**
 * Sync mod_ckls activity names when CKLS course title changes (no-op if mod_ckls absent).
 *
 * @param int $localcourseid
 * @return void
 */
function local_ckls_sync_linked_activity_names(int $localcourseid): void {
    global $CFG;

    $syncfile = $CFG->dirroot . '/mod/ckls/classes/sync/activity_name_sync.php';
    if (!is_readable($syncfile)) {
        return;
    }
    require_once($syncfile);
    \mod_ckls\sync\activity_name_sync::sync_for_local_course($localcourseid);
}

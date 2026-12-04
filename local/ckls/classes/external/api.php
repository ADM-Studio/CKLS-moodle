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

namespace local_ckls\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/ckls/lib.php');

use core_external\external_api;
use core_external\external_description;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ckls\api\v2_client;
use local_ckls\exception\ckls_exception;
use local_ckls\import\course_importer;
use local_ckls\library\remover;
use local_ckls\output\course_card_formatter;
use local_ckls\publish\publisher;

/**
 * Web service functions for the Capabl Catalogue and the activity picker.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api extends external_api {
    /**
     * Parameters for publish_sessions.
     *
     * @return external_function_parameters
     */
    public static function publish_sessions_parameters(): external_function_parameters {
        return new external_function_parameters([
            'sessionids' => new external_multiple_structure(new external_value(PARAM_INT, 'Session id')),
            'publish' => new external_value(PARAM_BOOL, 'Publish or hide'),
        ]);
    }

    /**
     * Publish or hide sessions in the global catalog.
     *
     * @param array $sessionids
     * @param bool $publish
     * @return array
     */
    public static function publish_sessions(array $sessionids, bool $publish): array {
        global $USER;
        self::validate_context(\context_system::instance());
        require_capability('local/ckls:publishcatalog', \context_system::instance());
        $params = self::validate_parameters(self::publish_sessions_parameters(), compact('sessionids', 'publish'));
        publisher::set_catalog_visibility($params['sessionids'], $params['publish'], (int) $USER->id);
        return ['success' => true];
    }

    /**
     * Return structure for publish_sessions.
     *
     * @return external_description
     */
    public static function publish_sessions_returns(): external_description {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success'),
        ]);
    }

    /**
     * Parameters for refresh_training.
     *
     * @return external_function_parameters
     */
    public static function refresh_training_parameters(): external_function_parameters {
        return new external_function_parameters([
            'localcourseid' => new external_value(PARAM_INT, 'Local course id'),
        ]);
    }

    /**
     * Refresh an imported training course from CKLS.
     *
     * @param int $localcourseid
     * @return array
     */
    public static function refresh_training(int $localcourseid): array {
        self::require_manage_capability();
        $params = self::validate_parameters(self::refresh_training_parameters(), compact('localcourseid'));
        $importer = new course_importer();
        $importer->refresh_course($params['localcourseid']);
        return ['success' => true];
    }

    /**
     * Return structure for refresh_training.
     *
     * @return external_description
     */
    public static function refresh_training_returns(): external_description {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success'),
        ]);
    }

    /**
     * Parameters for list_imported.
     *
     * @return external_function_parameters
     */
    public static function list_imported_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * List imported CKLS courses and their sessions.
     *
     * @return array
     */
    public static function list_imported(): array {
        global $DB;
        self::validate_context(\context_system::instance());
        require_capability('local/ckls:manage', \context_system::instance());

        $courses = $DB->get_records('local_ckls_course', null, 'title ASC');

        $languages = [];
        $rs = $DB->get_recordset('local_ckls_session_language', null, 'id ASC', 'id, sessionid, languagecode');
        foreach ($rs as $row) {
            $languages[(int) $row->sessionid][] = $row->languagecode;
        }
        $rs->close();

        $blocked = remover::get_blocked_session_ids();
        $sessionsbycourse = [];
        $rs = $DB->get_recordset('local_ckls_session', null, 'startat ASC, id ASC');
        foreach ($rs as $session) {
            $codes = $languages[(int) $session->id] ?? [];
            if (!$codes && trim((string) $session->languagecode) !== '') {
                $codes = [trim((string) $session->languagecode)];
            }
            $display = course_card_formatter::format_languages_display($codes);
            $sessionsbycourse[(int) $session->courseid][] = [
                'id' => (int) $session->id,
                'title' => $session->title,
                'status' => $session->status ?? '',
                'published_catalog' => (bool) $session->published_catalog,
                'stale' => (bool) $session->stale,
                'startat' => $session->startat ? userdate($session->startat) : '',
                'languages' => $codes,
                'languagechips' => $display['languagechips'] ?? [],
                'blocked' => isset($blocked[(int) $session->id]),
            ];
        }
        $rs->close();

        $result = [];
        foreach ($courses as $course) {
            $sessiondata = $sessionsbycourse[(int) $course->id] ?? [];
            $publishedcount = count(array_filter($sessiondata, fn($s) => $s['published_catalog']));
            $canremove = !array_filter($sessiondata, fn($s) => $s['blocked']);
            foreach ($sessiondata as &$session) {
                unset($session['blocked']);
            }
            unset($session);

            $card = course_card_formatter::from_db_record($course, ['variant' => 'compact']);
            $result[] = array_merge([
                'id' => (int) $course->id,
                'status' => $course->status ?? '',
                'referencecode' => $course->referencecode ?? '',
                'importedat' => $course->importedat ? userdate($course->importedat) : '',
                'session_count' => count($sessiondata),
                'published_count' => $publishedcount,
                'can_remove' => $canremove,
                'sessions' => $sessiondata,
            ], self::card_to_api($card));
        }
        return ['courses' => $result];
    }

    /**
     * Return structure for list_imported.
     *
     * @return external_description
     */
    public static function list_imported_returns(): external_description {
        return new external_single_structure([
            'courses' => new external_multiple_structure(new external_single_structure(array_merge([
                'id' => new external_value(PARAM_INT, 'Local course id'),
                'status' => new external_value(PARAM_TEXT, 'Status'),
                'referencecode' => new external_value(PARAM_TEXT, 'Reference code'),
                'importedat' => new external_value(PARAM_TEXT, 'Imported at'),
                'session_count' => new external_value(PARAM_INT, 'Session count'),
                'published_count' => new external_value(PARAM_INT, 'Published session count'),
                'can_remove' => new external_value(PARAM_BOOL, 'Can remove from library'),
                'sessions' => new external_multiple_structure(new external_single_structure(array_merge([
                    'id' => new external_value(PARAM_INT, 'Session id'),
                    'title' => new external_value(PARAM_TEXT, 'Title'),
                    'status' => new external_value(PARAM_TEXT, 'Status'),
                    'published_catalog' => new external_value(PARAM_BOOL, 'Published'),
                    'stale' => new external_value(PARAM_BOOL, 'Stale'),
                    'startat' => new external_value(PARAM_TEXT, 'Start'),
                ], self::session_language_fields_structure()))),
            ], self::card_fields_structure()))),
        ]);
    }

    /**
     * Parameters for trigger_sync.
     *
     * @return external_function_parameters
     */
    public static function trigger_sync_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Queue a full CKLS library sync.
     *
     * @return array
     */
    public static function trigger_sync(): array {
        self::require_manage_capability();
        \local_ckls\sync\sync_runner::queue_full_sync();
        return ['success' => true];
    }

    /**
     * Return structure for trigger_sync.
     *
     * @return external_description
     */
    public static function trigger_sync_returns(): external_description {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success'),
        ]);
    }

    /**
     * Parameters for test_connection.
     *
     * @return external_function_parameters
     */
    public static function test_connection_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Test the CKLS API connection.
     *
     * @return array
     */
    public static function test_connection(): array {
        self::require_manage_capability();
        unset_config(\local_ckls\admin\setting_connection_check::PENDING_FLAG, 'local_ckls');

        $result = [
            'success' => false,
            'sessioncount' => 0,
            'message' => '',
            'syncactive' => \local_ckls\sync\sync_runner::is_full_sync_active(),
        ];
        try {
            $probe = (new v2_client())->test_connection();
            $result['success'] = true;
            $result['sessioncount'] = (int) ($probe['sessioncount'] ?? 0);
        } catch (\Throwable $e) {
            $result['message'] = $e->getMessage();
        }
        return $result;
    }

    /**
     * Return structure for test_connection.
     *
     * @return external_description
     */
    public static function test_connection_returns(): external_description {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether CKLS accepted the credentials'),
            'sessioncount' => new external_value(PARAM_INT, 'Sessions retrieved in probe'),
            'message' => new external_value(PARAM_TEXT, 'Error message when the connection failed'),
            'syncactive' => new external_value(PARAM_BOOL, 'Whether a full sync is already queued or running'),
        ]);
    }

    /**
     * Parameters for get_sync_status.
     *
     * @return external_function_parameters
     */
    public static function get_sync_status_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Get the last sync time and the progress of a running sync.
     *
     * @return array
     */
    public static function get_sync_status(): array {
        global $DB;
        self::require_manage_capability();

        $lastsync = (int) get_config('local_ckls', 'last_sync_at');
        $lastlog = $DB->get_record_sql(
            'SELECT * FROM {local_ckls_sync_log} ORDER BY timecreated DESC',
            null,
            IGNORE_MULTIPLE
        );

        $logdata = null;
        $lastlogtime = 0;
        if ($lastlog) {
            $lastlogtime = (int) $lastlog->timecreated;
            $logdata = [
                'timecreated' => userdate($lastlog->timecreated),
                'success' => (bool) $lastlog->success,
                'courses_synced' => (int) $lastlog->courses_synced,
                'sessions_synced' => (int) $lastlog->sessions_synced,
                'duration' => (int) $lastlog->duration,
                'errormessage' => $lastlog->errormessage ?? '',
            ];
        }

        $progress = \local_ckls\sync\sync_progress::snapshot();

        $status = [
            'last_sync_at' => $lastsync ? userdate($lastsync) : '',
            'last_sync_timestamp' => $lastsync,
            'last_log_time' => $lastlogtime,
            'in_progress' => $progress['in_progress'],
            'queued' => $progress['queued'],
            'phase' => $progress['phase'],
            'courses_total' => $progress['courses_total'],
            'courses_done' => $progress['courses_done'],
            'sync_started_at' => $progress['started_at'],
        ];
        if ($logdata !== null) {
            $status['last_log'] = $logdata;
        }
        return $status;
    }

    /**
     * Return structure for get_sync_status.
     *
     * @return external_description
     */
    public static function get_sync_status_returns(): external_description {
        return new external_single_structure([
            'last_sync_at' => new external_value(PARAM_TEXT, 'Last sync formatted'),
            'last_sync_timestamp' => new external_value(PARAM_INT, 'Last sync unix time'),
            'last_log_time' => new external_value(PARAM_INT, 'Last sync log unix time'),
            'in_progress' => new external_value(PARAM_BOOL, 'Sync currently running'),
            'queued' => new external_value(PARAM_BOOL, 'Sync queued, waiting for cron to start it'),
            'phase' => new external_value(PARAM_ALPHA, 'Current phase: courses, sessions or languages'),
            'courses_total' => new external_value(PARAM_INT, 'Items expected in the current phase'),
            'courses_done' => new external_value(PARAM_INT, 'Items done in the current phase'),
            'sync_started_at' => new external_value(PARAM_INT, 'Sync started unix time'),
            'last_log' => new external_single_structure([
                'timecreated' => new external_value(PARAM_TEXT, 'Log time'),
                'success' => new external_value(PARAM_BOOL, 'Success'),
                'courses_synced' => new external_value(PARAM_INT, 'Courses synced'),
                'sessions_synced' => new external_value(PARAM_INT, 'Sessions synced'),
                'duration' => new external_value(PARAM_INT, 'Duration seconds'),
                'errormessage' => new external_value(PARAM_TEXT, 'Error message'),
            ], 'Last sync log entry', VALUE_OPTIONAL),
        ]);
    }

    /**
     * Parameters for remove_course.
     *
     * @return external_function_parameters
     */
    public static function remove_course_parameters(): external_function_parameters {
        return new external_function_parameters([
            'localcourseid' => new external_value(PARAM_INT, 'Local course id'),
        ]);
    }

    /**
     * Remove an imported course and its sessions from the library.
     *
     * @param int $localcourseid
     * @return array
     */
    public static function remove_course(int $localcourseid): array {
        self::require_manage_capability();
        $params = self::validate_parameters(self::remove_course_parameters(), compact('localcourseid'));
        try {
            remover::remove_course($params['localcourseid']);
        } catch (ckls_exception $e) {
            throw new \moodle_exception('error_removeblocked', 'local_ckls', '', $e->getMessage());
        }
        return ['success' => true];
    }

    /**
     * Return structure for remove_course.
     *
     * @return external_description
     */
    public static function remove_course_returns(): external_description {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success'),
        ]);
    }

    /**
     * Parameters for clear_library.
     *
     * @return external_function_parameters
     */
    public static function clear_library_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Remove all imported CKLS content that is not used by activities.
     *
     * @return array
     */
    public static function clear_library(): array {
        self::require_manage_capability();
        $result = remover::clear_library();
        $hasblockers = !empty($result['blockers']);
        $hasremoved = $result['removed_courses'] > 0 || $result['removed_sessions'] > 0;

        return [
            'success' => $hasremoved || !$hasblockers,
            'removed_courses' => $result['removed_courses'],
            'removed_sessions' => $result['removed_sessions'],
            'blockers' => $result['blockers'],
            'partial' => $hasblockers && $hasremoved,
        ];
    }

    /**
     * Return structure for clear_library.
     *
     * @return external_description
     */
    public static function clear_library_returns(): external_description {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Success'),
            'removed_courses' => new external_value(PARAM_INT, 'Courses removed'),
            'removed_sessions' => new external_value(PARAM_INT, 'Sessions removed'),
            'partial' => new external_value(PARAM_BOOL, 'Partial clear'),
            'blockers' => new external_multiple_structure(new external_single_structure([
                'sessiontitle' => new external_value(PARAM_TEXT, 'Session title'),
                'activityname' => new external_value(PARAM_TEXT, 'Activity name'),
                'moodlecoursename' => new external_value(PARAM_TEXT, 'Moodle course'),
                'cmid' => new external_value(PARAM_INT, 'Course module id'),
                'editurl' => new external_value(PARAM_URL, 'Edit activity URL'),
            ])),
        ]);
    }

    /**
     * Parameters for list_published_catalog.
     *
     * @return external_function_parameters
     */
    public static function list_published_catalog_parameters(): external_function_parameters {
        return new external_function_parameters([
            'query' => new external_value(PARAM_TEXT, 'Search query', VALUE_DEFAULT, ''),
            'includesessionid' => new external_value(PARAM_INT, 'Ensure this session is included', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * List catalog-published courses and sessions for the activity picker.
     *
     * @param string $query
     * @param int $includesessionid
     * @return array
     */
    public static function list_published_catalog(string $query = '', int $includesessionid = 0): array {
        require_once($GLOBALS['CFG']->dirroot . '/local/ckls/lib.php');

        $context = self::resolve_catalog_context();
        self::validate_context($context);
        require_capability('mod/ckls:addinstance', $context);

        $params = self::validate_parameters(self::list_published_catalog_parameters(), [
            'query' => $query,
            'includesessionid' => $includesessionid,
        ]);
        $catalog = local_ckls_get_published_catalog($params['query']);

        if (!empty($params['includesessionid'])) {
            $catalog = self::merge_linked_session_into_catalog($catalog, (int) $params['includesessionid']);
        }

        $courses = [];
        foreach ($catalog['courses'] as $course) {
            $sessions = [];
            foreach ($course['sessions'] as $session) {
                $sessions[] = [
                    'id' => $session['id'],
                    'title' => $session['title'],
                    'status' => $session['status'],
                    'startat' => $session['startat'] ? userdate($session['startat']) : '',
                ];
            }
            $card = course_card_formatter::from_db_record(
                (object) [
                    'title' => $course['title'],
                    'pictureurl' => $course['pictureurl'] ?? '',
                    'type' => $course['type'] ?? '',
                    'durationtext' => $course['durationtext'] ?? '',
                    'languagecode' => $course['languagecode'] ?? '',
                    'description' => $course['description'] ?? '',
                    'descriptionexcerpt' => $course['descriptionexcerpt'] ?? '',
                    'referencecode' => $course['referencecode'] ?? '',
                ],
                ['variant' => 'default']
            );
            $courses[] = array_merge([
                'id' => $course['id'],
                'referencecode' => $course['referencecode'],
                'sessions' => $sessions,
            ], self::card_to_api($card));
        }

        return ['courses' => $courses];
    }

    /**
     * Parameters for get_linked_session.
     *
     * @return external_function_parameters
     */
    public static function get_linked_session_parameters(): external_function_parameters {
        return new external_function_parameters([
            'sessionid' => new external_value(PARAM_INT, 'Local CKLS session id'),
        ]);
    }

    /**
     * Get the CKLS course and session linked to an activity being edited.
     *
     * @param int $sessionid
     * @return array
     */
    public static function get_linked_session(int $sessionid): array {
        global $DB;

        require_once($GLOBALS['CFG']->dirroot . '/local/ckls/lib.php');

        $context = self::resolve_catalog_context();
        self::validate_context($context);
        require_capability('mod/ckls:addinstance', $context);

        $params = self::validate_parameters(self::get_linked_session_parameters(), compact('sessionid'));
        $session = $DB->get_record('local_ckls_session', ['id' => $params['sessionid']], '*', MUST_EXIST);
        $course = $DB->get_record('local_ckls_course', ['id' => $session->courseid], '*', MUST_EXIST);

        $published = !empty($session->published_catalog)
            && empty($session->stale)
            && empty($course->stale)
            && ($course->status ?? '') === 'PUBLISHED';

        $card = course_card_formatter::from_db_record($course, ['variant' => 'horizontal']);
        $unavailablereason = '';
        if (!$published) {
            $unavailablereason = get_string('catalogsessionunavailable', 'ckls');
        }

        return [
            'published' => $published,
            'unavailablereason' => $unavailablereason,
            'course' => array_merge([
                'id' => (int) $course->id,
                'referencecode' => $course->referencecode ?? '',
            ], self::card_to_api($card)),
            'session' => array_merge([
                'id' => (int) $session->id,
                'title' => $session->title,
                'status' => $session->status ?? '',
                'startat' => $session->startat ? userdate((int) $session->startat) : '',
            ], self::session_languages_to_api((int) $session->id)),
        ];
    }

    /**
     * Return structure for get_linked_session.
     *
     * @return external_description
     */
    public static function get_linked_session_returns(): external_description {
        return new external_single_structure([
            'published' => new external_value(PARAM_BOOL, 'Session is published in catalog'),
            'unavailablereason' => new external_value(PARAM_TEXT, 'Warning when not published', VALUE_OPTIONAL),
            'course' => new external_single_structure(array_merge([
                'id' => new external_value(PARAM_INT, 'Local course id'),
                'referencecode' => new external_value(PARAM_TEXT, 'Reference code'),
            ], self::card_fields_structure())),
            'session' => new external_single_structure(array_merge([
                'id' => new external_value(PARAM_INT, 'Session id'),
                'title' => new external_value(PARAM_TEXT, 'Title'),
                'status' => new external_value(PARAM_TEXT, 'Status'),
                'startat' => new external_value(PARAM_TEXT, 'Start'),
            ], self::session_language_fields_structure())),
        ]);
    }

    /**
     * Return structure for list_published_catalog.
     *
     * @return external_description
     */
    public static function list_published_catalog_returns(): external_description {
        return new external_single_structure([
            'courses' => new external_multiple_structure(new external_single_structure(array_merge([
                'id' => new external_value(PARAM_INT, 'Local course id'),
                'referencecode' => new external_value(PARAM_TEXT, 'Reference code'),
                'sessions' => new external_multiple_structure(new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Session id'),
                    'title' => new external_value(PARAM_TEXT, 'Title'),
                    'status' => new external_value(PARAM_TEXT, 'Status'),
                    'startat' => new external_value(PARAM_TEXT, 'Start'),
                ])),
            ], self::card_fields_structure()))),
        ]);
    }

    /**
     * Content manager web services: always validate system context (AJAX has no $PAGE context).
     *
     * @return void
     */
    private static function require_manage_capability(): void {
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ckls:manage', $context);
    }

    /**
     * Resolve context for the activity picker (Moodle AJAX passes contextid on the request).
     *
     * @return \context
     */
    private static function resolve_catalog_context(): \context {
        $contextid = optional_param('contextid', 0, PARAM_INT);
        if ($contextid) {
            $context = \context::instance_by_id($contextid);
            if ($context->contextlevel === CONTEXT_MODULE) {
                return $context->get_course_context(true);
            }
            if ($context->contextlevel === CONTEXT_COURSE) {
                return $context;
            }
        }
        return \context_system::instance();
    }

    /**
     * External API field definitions for course card data.
     *
     * @return array<string, external_value>
     */
    private static function language_chip_fields_structure(): array {
        return [
            'code' => new external_value(PARAM_TEXT, 'Language code'),
            'languageshort' => new external_value(PARAM_TEXT, 'Short label'),
            'languagelabel' => new external_value(PARAM_TEXT, 'Full label'),
        ];
    }

    /**
     * Return structure fields for session languages.
     *
     * @return array
     */
    private static function session_language_fields_structure(): array {
        return [
            'languages' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Language code'),
                'Session language codes',
                VALUE_OPTIONAL
            ),
            'languagechips' => new external_multiple_structure(
                new external_single_structure(self::language_chip_fields_structure()),
                'Session language chips',
                VALUE_OPTIONAL
            ),
        ];
    }

    /**
     * Return structure fields shared by course cards.
     *
     * @return array
     */
    private static function card_fields_structure(): array {
        return [
            'title' => new external_value(PARAM_TEXT, 'Title'),
            'pictureurl' => new external_value(PARAM_TEXT, 'Thumbnail URL', VALUE_OPTIONAL),
            'hasimage' => new external_value(PARAM_BOOL, 'Has thumbnail'),
            'type' => new external_value(PARAM_TEXT, 'Type'),
            'typelabel' => new external_value(PARAM_TEXT, 'Type label'),
            'typeclass' => new external_value(PARAM_ALPHANUMEXT, 'Type CSS class'),
            'duration' => new external_value(PARAM_TEXT, 'Duration', VALUE_OPTIONAL),
            'hasduration' => new external_value(PARAM_BOOL, 'Has duration', VALUE_OPTIONAL),
            'language' => new external_value(PARAM_TEXT, 'Language short code', VALUE_OPTIONAL),
            'languagecode' => new external_value(PARAM_TEXT, 'Language code', VALUE_OPTIONAL),
            'languagelabel' => new external_value(PARAM_TEXT, 'Language label', VALUE_OPTIONAL),
            'languageshort' => new external_value(PARAM_TEXT, 'Language short label', VALUE_OPTIONAL),
            'haslanguage' => new external_value(PARAM_BOOL, 'Has language', VALUE_OPTIONAL),
            'languagechips' => new external_multiple_structure(
                new external_single_structure(self::language_chip_fields_structure()),
                'Language chips',
                VALUE_OPTIONAL
            ),
            'hasreferencecode' => new external_value(PARAM_BOOL, 'Has reference code', VALUE_OPTIONAL),
            'hasmeta' => new external_value(PARAM_BOOL, 'Has meta chips', VALUE_OPTIONAL),
            'descriptionexcerpt' => new external_value(PARAM_TEXT, 'Description excerpt', VALUE_OPTIONAL),
            'descriptionfull' => new external_value(PARAM_TEXT, 'Full description', VALUE_OPTIONAL),
        ];
    }

    /**
     * Format a session's language codes for web service output.
     *
     * @param int $sessionid
     * @return array{languages: array<int, string>, languagechips: array<int, array<string, string>>}
     */
    private static function session_languages_to_api(int $sessionid): array {
        $codes = local_ckls_get_session_language_codes($sessionid);
        $display = course_card_formatter::format_languages_display($codes);

        return [
            'languages' => $codes,
            'languagechips' => $display['languagechips'] ?? [],
        ];
    }

    /**
     * Keep only the course card fields declared in the return structure.
     *
     * @param array<string, mixed> $card
     * @return array<string, mixed>
     */
    private static function card_to_api(array $card): array {
        return [
            'title' => $card['title'] ?? '',
            'pictureurl' => $card['pictureurl'] ?? '',
            'hasimage' => !empty($card['hasimage']),
            'type' => $card['type'] ?? '',
            'typelabel' => $card['typelabel'] ?? '',
            'typeclass' => $card['typeclass'] ?? '',
            'duration' => $card['duration'] ?? '',
            'hasduration' => !empty($card['hasduration']),
            'language' => $card['language'] ?? '',
            'languagecode' => $card['languagecode'] ?? '',
            'languagelabel' => $card['languagelabel'] ?? '',
            'languageshort' => $card['languageshort'] ?? '',
            'haslanguage' => !empty($card['haslanguage']),
            'languagechips' => $card['languagechips'] ?? [],
            'hasreferencecode' => !empty($card['hasreferencecode']),
            'hasmeta' => !empty($card['hasmeta']),
            'descriptionexcerpt' => $card['descriptionexcerpt'] ?? '',
            'descriptionfull' => $card['descriptionfull'] ?? '',
        ];
    }

    /**
     * Ensure a linked session appears in catalog results for form pre-selection.
     *
     * @param array{courses: array<int, array<string, mixed>>} $catalog
     * @param int $sessionid
     * @return array{courses: array<int, array<string, mixed>>}
     */
    private static function merge_linked_session_into_catalog(array $catalog, int $sessionid): array {
        global $DB;

        if ($sessionid <= 0) {
            return $catalog;
        }

        foreach ($catalog['courses'] as $course) {
            foreach ($course['sessions'] as $session) {
                if ((int) $session['id'] === $sessionid) {
                    return $catalog;
                }
            }
        }

        $session = $DB->get_record('local_ckls_session', ['id' => $sessionid], '*', IGNORE_MISSING);
        if (!$session) {
            return $catalog;
        }

        $course = $DB->get_record('local_ckls_course', ['id' => $session->courseid], '*', IGNORE_MISSING);
        if (!$course) {
            return $catalog;
        }

        $card = course_card_formatter::from_db_record($course, ['variant' => 'default']);
        $catalog['courses'][] = array_merge([
            'id' => (int) $course->id,
            'referencecode' => $course->referencecode ?? '',
            'sessions' => [[
                'id' => (int) $session->id,
                'title' => $session->title,
                'status' => $session->status ?? '',
                'startat' => $session->startat ? userdate((int) $session->startat) : '',
            ]],
        ], self::card_to_api($card));

        return $catalog;
    }
}

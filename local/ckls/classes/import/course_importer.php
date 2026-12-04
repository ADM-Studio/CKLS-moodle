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

namespace local_ckls\import;

use local_ckls\api\endpoints;
use local_ckls\api\id_resolver;
use local_ckls\api\v1_client;
use local_ckls\api\v2_client;
use local_ckls\exception\ckls_exception;
use local_ckls\output\course_card_formatter;
use local_ckls\sync\session_language_sync;

/**
 * Imports a CKLS training course and selected sessions into the local library.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_importer {
    /** @var v1_client CKLS v1 API client. */
    private v1_client $v1;
    /** @var v2_client CKLS v2 API client. */
    private v2_client $v2;
    /** @var id_resolver Resolves v1 GUIDs to v2 IDs. */
    private id_resolver $resolver;

    /**
     * Constructor.
     *
     * @param v1_client|null $v1
     * @param v2_client|null $v2
     * @param id_resolver|null $resolver
     */
    public function __construct(?v1_client $v1 = null, ?v2_client $v2 = null, ?id_resolver $resolver = null) {
        $this->v1 = $v1 ?? new v1_client();
        $this->v2 = $v2 ?? new v2_client();
        $this->resolver = $resolver ?? new id_resolver($this->v2, $this->v1);
    }

    /**
     * Preview sessions for a training without saving.
     *
     * @param string $trainingguid
     * @return array{course: array, sessions: array<int, array>}
     */
    public function preview(string $trainingguid): array {
        $v1training = $this->v1->get_training($trainingguid);
        if ($v1training === null) {
            throw new ckls_exception('Training course not found: ' . $trainingguid);
        }

        $courseid = $this->resolver->resolve_course_id($trainingguid);
        $v2course = $this->v2->get_training_course($courseid);
        $v1sessions = $this->v1->get_training_sessions($trainingguid);

        $sessions = [];
        foreach ($v1sessions as $v1session) {
            $guid = strtoupper($v1session['guid'] ?? '');
            if (empty($guid)) {
                continue;
            }
            $v2session = $this->resolver->resolve_session_data($guid);
            $sessions[] = $this->format_session_preview($v1session, $v2session);
        }

        return [
            'course' => $this->format_course_preview($v1training, $v2course, $trainingguid),
            'sessions' => $sessions,
        ];
    }

    /**
     * Import training course metadata only (no session fetch).
     *
     * @param string $trainingguid
     * @param array|null $v1item
     * @param int|null $userid
     * @return int
     */
    public function import_course_only(string $trainingguid, ?array $v1item = null, ?int $userid = null): int {
        global $USER;

        $guid = strtoupper(trim($trainingguid));
        $v1training = $v1item;
        if ($v1training === null) {
            $v1training = $this->v1->get_training($guid);
            if ($v1training === null) {
                throw new ckls_exception('Training course not found: ' . $guid);
            }
        }

        $courseid = $this->resolver->resolve_course_id($guid);
        $v2course = $this->v2->get_training_course($courseid);
        $now = time();
        $userid = $userid ?? (int) $USER->id;

        return $this->upsert_course($v2course, [
            'guid' => $guid,
            'referencecode' => $v1training['code'] ?? '',
            'code' => $v1training['code'] ?? '',
            'thumbnail' => $v1training['thumbnail'] ?? '',
        ], $now, $userid);
    }

    /**
     * Import training course (hidden) and return local course id.
     *
     * @param string $trainingguid
     * @param int|null $userid
     * @return int
     */
    public function import_course(string $trainingguid, ?int $userid = null): int {
        global $USER;

        $preview = $this->preview($trainingguid);
        $v2course = $this->v2->get_training_course((int) $preview['course']['ckls_id']);
        $now = time();
        $userid = $userid ?? (int) $USER->id;
        $meta = $preview['course'];
        $meta['referencecode'] = $meta['code'] ?? '';

        return $this->upsert_course($v2course, $meta, $now, $userid);
    }

    /**
     * Import selected sessions for an already-imported course.
     *
     * @param int $localcourseid Local course row id
     * @param array<int, string> $sessionguids Session UUIDs to import
     * @return array<int, int> Local session ids
     */
    public function import_sessions(int $localcourseid, array $sessionguids): array {
        global $DB;

        $course = $DB->get_record('local_ckls_course', ['id' => $localcourseid], '*', MUST_EXIST);
        $now = time();
        $imported = [];

        foreach ($sessionguids as $guid) {
            $guid = strtoupper(trim($guid));
            if (empty($guid)) {
                continue;
            }
            $v2session = $this->resolver->resolve_session_data($guid);
            if ($v2session === null) {
                throw new ckls_exception('Session not found in CKLS: ' . $guid);
            }
            $imported[] = $this->upsert_session($v2session, $course, $now);
        }

        return $imported;
    }

    /**
     * Import course and selected sessions in one step.
     *
     * @param string $trainingguid
     * @param array $sessionguids
     * @param int|null $userid
     * @return \stdClass {localcourseid, sessionids[]}
     */
    public function import_training(string $trainingguid, array $sessionguids, ?int $userid = null): \stdClass {
        $localcourseid = $this->import_course($trainingguid, $userid);
        $sessionids = $this->import_sessions($localcourseid, $sessionguids);
        return (object) [
            'localcourseid' => $localcourseid,
            'sessionids' => $sessionids,
        ];
    }

    /**
     * Refresh an imported course and all its known sessions from CKLS.
     *
     * @param int $localcourseid
     * @return void
     */
    public function refresh_course(int $localcourseid): void {
        global $DB;

        $course = $DB->get_record('local_ckls_course', ['id' => $localcourseid], '*', MUST_EXIST);
        $trainingguid = $course->ckls_uuid;

        $v2course = $this->v2->get_training_course((int) $course->ckls_id);
        $now = time();
        $this->upsert_course($v2course, ['referencecode' => $course->referencecode ?? ''], $now, (int) $course->importedby);

        $v1sessions = $this->v1->get_training_sessions($trainingguid);
        $guids = array_map(fn($s) => strtoupper($s['guid'] ?? ''), $v1sessions);
        $guids = array_filter($guids);

        $existing = $DB->get_records('local_ckls_session', ['courseid' => $localcourseid]);
        foreach ($existing as $session) {
            if (!in_array(strtoupper($session->ckls_uuid), $guids, true)) {
                $session->stale = 1;
                $session->timemodified = $now;
                $DB->update_record('local_ckls_session', $session);
            }
        }

        $this->import_sessions($localcourseid, $guids);
        local_ckls_sync_linked_activity_names($localcourseid);
    }

    /**
     * Insert or update a course from a v2 training course payload (no extra API calls).
     *
     * @param array $v2course Item from /v2/training-courses
     * @param int $userid
     * @return int Local course id
     */
    public function upsert_course_from_v2(array $v2course, int $userid): int {
        return $this->upsert_course($v2course, [
            'guid' => $v2course['uuid'] ?? '',
            'referencecode' => $v2course['referenceCode'] ?? '',
        ], time(), $userid);
    }

    /**
     * Insert or update a session from a v2 training session payload.
     *
     * Without $fetchlanguages only the primary language is stored and the session is
     * left for a later translations pass (languagessyncedat = 0) when it is new or changed.
     *
     * @param array $v2session Item from /v2/training-sessions
     * @param \stdClass $course Local course record
     * @param bool $fetchlanguages Fetch translations now (one API call)
     * @return int Local session id
     */
    public function upsert_session_from_v2(array $v2session, \stdClass $course, bool $fetchlanguages = true): int {
        return $this->upsert_session($v2session, $course, time(), $fetchlanguages);
    }

    /**
     * Insert or update the local course record from CKLS data.
     *
     * @param array $v2data
     * @param array $meta
     * @param int $now
     * @param int $userid
     * @return int
     */
    private function upsert_course(array $v2data, array $meta, int $now, int $userid): int {
        global $DB;

        $cklsid = (int) $v2data['id'];
        $existing = $DB->get_record('local_ckls_course', ['ckls_id' => $cklsid]);

        $description = $v2data['description'] ?? null;
        $record = (object) [
            'ckls_id' => $cklsid,
            'ckls_uuid' => strtoupper($v2data['uuid'] ?? ($meta['guid'] ?? '')),
            'title' => \core_text::substr($v2data['title'] ?? ($meta['title'] ?? ''), 0, 255),
            'description' => $description,
            'descriptionexcerpt' => \local_ckls\output\course_card_formatter::compute_description_excerpt($description),
            'pictureurl' => $v2data['pictureUrl'] ?? ($meta['thumbnail'] ?? null),
            'type' => $v2data['type'] ?? null,
            'status' => $v2data['status'] ?? null,
            'languagecode' => $v2data['languageCode'] ?? ($meta['language'] ?? null),
            'durationtext' => $v2data['durationText'] ?? ($meta['duration'] ?? null),
            'referencecode' => \core_text::substr($meta['referencecode'] ?? ($meta['code'] ?? ''), 0, 100),
            'ckls_modifiedat' => endpoints::parse_datetime($v2data['modifiedAt'] ?? null),
            'syncedat' => $now,
            'importedat' => $now,
            'importedby' => $userid,
            'stale' => 0,
            'timemodified' => $now,
        ];

        if ($existing) {
            $record->id = $existing->id;
            $record->importedat = $existing->importedat ?: $now;
            $record->importedby = $existing->importedby ?: $userid;
            $DB->update_record('local_ckls_course', $record);
            if ($existing->title !== $record->title) {
                local_ckls_sync_linked_activity_names((int) $existing->id);
            }
            return (int) $existing->id;
        }

        $record->visible = 0;
        $record->timecreated = $now;
        return (int) $DB->insert_record('local_ckls_course', $record);
    }

    /**
     * Insert or update a local session record from CKLS data.
     *
     * @param array $v2data
     * @param \stdClass $course
     * @param int $now
     * @param bool $fetchlanguages
     * @return int
     */
    private function upsert_session(array $v2data, \stdClass $course, int $now, bool $fetchlanguages = true): int {
        global $DB;

        $cklsid = (int) $v2data['id'];
        $existing = $DB->get_record('local_ckls_session', ['ckls_id' => $cklsid]);

        $record = (object) [
            'ckls_id' => $cklsid,
            'ckls_uuid' => strtoupper($v2data['uuid'] ?? ''),
            'course_ckls_id' => (int) $course->ckls_id,
            'courseid' => (int) $course->id,
            'title' => \core_text::substr($v2data['title'] ?? '', 0, 255),
            'startat' => endpoints::parse_datetime($v2data['startAt'] ?? null),
            'endat' => endpoints::parse_datetime($v2data['endAt'] ?? null),
            'status' => $v2data['status'] ?? null,
            'languagecode' => $v2data['languageCode'] ?? null,
            'ckls_modifiedat' => endpoints::parse_datetime($v2data['modifiedAt'] ?? null),
            'syncedat' => $now,
            'stale' => 0,
            'timemodified' => $now,
        ];

        $changed = !$existing || (int) $existing->ckls_modifiedat !== (int) $record->ckls_modifiedat
            || empty($existing->languagessyncedat);
        if ($existing) {
            $record->id = $existing->id;
            $record->published_catalog = $existing->published_catalog ?? 0;
            if ($changed && !$fetchlanguages) {
                $record->languagessyncedat = 0;
            }
            $DB->update_record('local_ckls_session', $record);
            $localsessionid = (int) $existing->id;
        } else {
            $record->visible = 0;
            $record->published_catalog = 0;
            $record->languagessyncedat = 0;
            $record->timecreated = $now;
            $localsessionid = (int) $DB->insert_record('local_ckls_session', $record);
        }

        if ($fetchlanguages) {
            session_language_sync::sync_for_session($localsessionid, $cklsid, $v2data, $this->v2);
        } else if ($changed) {
            $primary = trim((string) ($v2data['languageCode'] ?? ''));
            session_language_sync::store_codes($localsessionid, $primary !== '' ? [$primary] : []);
        }

        return $localsessionid;
    }

    /**
     * Format a v1 training for the import preview.
     *
     * @param array $v1
     * @param array $v2
     * @param string $guid
     * @return array
     */
    private function format_course_preview(array $v1, array $v2, string $guid): array {
        $meta = [
            'type' => $v1['type'] ?? '',
            'title' => $v1['title'] ?? '',
            'language' => $v1['language'] ?? '',
            'code' => $v1['code'] ?? '',
            'duration' => $v1['duration'] ?? '',
            'description' => $v1['description'] ?? '',
            'thumbnail' => $v1['thumbnail'] ?? '',
        ];
        $card = \local_ckls\output\course_card_formatter::from_v2_payload($v2, $meta);

        return array_merge($card, [
            'guid' => strtoupper($guid),
            'ckls_id' => (int) ($v2['id'] ?? 0),
            'status' => endpoints::map_v1_status($v1['status'] ?? null) ?? ($v2['status'] ?? ''),
            'code' => $meta['code'] ?: ($v2['referenceCode'] ?? ''),
            'language' => $meta['language'] ?: ($v2['languageCode'] ?? ''),
        ]);
    }

    /**
     * Format a v1 session for the import preview.
     *
     * @param array $v1
     * @param array|null $v2
     * @return array
     */
    private function format_session_preview(array $v1, ?array $v2): array {
        $preview = [
            'guid' => strtoupper($v1['guid'] ?? ''),
            'ckls_id' => $v2 ? (int) ($v2['id'] ?? 0) : 0,
            'title' => $v2['title'] ?? ($v1['title'] ?? 'Session'),
            'status' => $v2['status'] ?? null,
            'start' => $v2['startAt'] ?? ($v1['start'] ?? null),
            'end' => $v2['endAt'] ?? ($v1['end'] ?? null),
            'language' => $v1['language'] ?? ($v2['languageCode'] ?? null),
            'languages' => [],
            'languagechips' => [],
        ];

        if ($v2) {
            $codes = session_language_sync::resolve_codes_for_preview($v2, $this->v2);
            $langdisplay = course_card_formatter::format_languages_display($codes);
            $preview['languages'] = $codes;
            $preview['languagechips'] = $langdisplay['languagechips'] ?? [];
            if (!empty($codes)) {
                $preview['language'] = $codes[0];
            }
        }

        return $preview;
    }
}

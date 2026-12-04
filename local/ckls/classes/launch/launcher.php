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

use local_ckls\api\client;
use local_ckls\exception\ckls_exception;
use local_ckls\sso\link_builder;

/**
 * Provisions the learner in CKLS, registers them and builds the SSO link.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class launcher {
    /** @var client CKLS v2 API client. */
    private client $client;
    /** @var link_builder SSO link builder. */
    private link_builder $ssobuilder;

    /**
     * Constructor.
     *
     * @param client|null $client
     * @param link_builder|null $ssobuilder
     */
    public function __construct(?client $client = null, ?link_builder $ssobuilder = null) {
        $this->client = $client ?? new client();
        $this->ssobuilder = $ssobuilder ?? new link_builder();
    }

    /**
     * Provision learner, register for session, return SSO URL.
     *
     * @param \stdClass $user
     * @param \stdClass $session
     * @param \stdClass $course
     * @param string $source
     * @return string
     */
    public function launch(\stdClass $user, \stdClass $session, \stdClass $course, string $source = 'catalog'): string {
        global $DB;

        $logbase = (object) [
            'userid' => $user->id,
            'sessionid' => $session->id,
            'timecreated' => time(),
        ];

        $profile = $this->ssobuilder->build_user_profile($user);
        $trainingid = (int) $course->ckls_id;
        $sessionid = (int) $session->ckls_id;

        if ($trainingid <= 0 || $sessionid <= 0) {
            throw new ckls_exception('CKLS training or session ID is missing.');
        }

        if ($profile['group_id'] <= 0) {
            throw new ckls_exception('Default entity ID is not configured.');
        }

        try {
            $learner = $this->resolve_learner($user, $profile, $logbase);
            $this->ensure_registration($learner, $session, $course, $logbase);

            $url = $this->ssobuilder->build_url($trainingid, $sessionid, $profile);

            $this->log_launch(array_merge((array) $logbase, [
                'ckls_learner_uuid' => $learner['uuid'] ?? '',
                'action' => 'redirected',
                'source' => $source,
                'success' => 1,
                'errormessage' => null,
            ]));

            return $url;
        } catch (ckls_exception $e) {
            $this->log_launch(array_merge((array) $logbase, [
                'action' => 'failed',
                'source' => $source,
                'success' => 0,
                'errormessage' => $e->getMessage(),
            ]));
            throw $e;
        }
    }

    /**
     * Find the CKLS learner for a Moodle user, creating it when missing.
     *
     * @param array{candidate_login: string, email: string, firstname: string, name: string, group_id: int} $profile
     * @param \stdClass $user
     * @param \stdClass $logbase
     * @return array
     */
    private function resolve_learner(\stdClass $user, array $profile, \stdClass $logbase): array {
        $response = $this->client->get_learners_by_email($profile['email']);
        $items = $response['items'] ?? [];

        if (!empty($items)) {
            $this->log_launch(array_merge((array) $logbase, [
                'ckls_learner_uuid' => $items[0]['uuid'] ?? '',
                'action' => 'found',
                'success' => 1,
                'errormessage' => null,
            ]));
            return $items[0];
        }

        $learnerdata = [
            'login' => $profile['candidate_login'],
            'email' => $profile['email'],
            'firstName' => $profile['firstname'],
            'lastName' => $profile['name'],
            'languageCode' => $this->map_language($user->lang ?? ''),
            'entity' => ['id' => $profile['group_id']],
            'enabled' => true,
        ];

        try {
            $created = $this->client->create_learner($learnerdata);
        } catch (ckls_exception $e) {
            if (strpos($e->getMessage(), '409') !== false) {
                throw new ckls_exception(get_string('launch_account_exists', 'local_ckls'));
            }
            throw $e;
        }

        $this->log_launch(array_merge((array) $logbase, [
            'ckls_learner_uuid' => $created['uuid'] ?? '',
            'action' => 'created',
            'success' => 1,
            'errormessage' => null,
        ]));

        return $created;
    }

    /**
     * Register the learner for the session unless already confirmed.
     *
     * @param array $learner
     * @param \stdClass $session
     * @param \stdClass $course
     * @param \stdClass $logbase
     * @return void
     */
    private function ensure_registration(array $learner, \stdClass $session, \stdClass $course, \stdClass $logbase): void {
        $learnerid = (int) ($learner['id'] ?? 0);
        $learneruuid = $learner['uuid'] ?? '';

        if ($learnerid <= 0 || empty($learneruuid)) {
            throw new ckls_exception('Invalid CKLS learner record.');
        }

        $registrations = $this->client->get_registrations($learnerid, (int) $session->ckls_id);
        $items = $registrations['items'] ?? [];

        foreach ($items as $reg) {
            if (($reg['status'] ?? '') === 'CONFIRMED') {
                return;
            }
        }

        $sessionguid = $this->resolve_v1_session_guid($course, $session);
        $learnerguid = strtoupper($learneruuid);

        $registerresponse = $this->client->register_session($sessionguid, $learnerguid);

        $values = $registerresponse['value'] ?? [];
        if (empty($registerresponse['success']) && empty($values)) {
            throw new ckls_exception('CKLS registration did not return a confirmed registration.');
        }

        $this->log_launch(array_merge((array) $logbase, [
            'ckls_learner_uuid' => $learneruuid,
            'action' => 'registered',
            'success' => 1,
            'errormessage' => null,
        ]));
    }

    /**
     * Resolve the v1 session GUID required by the registration endpoint.
     *
     * @param \stdClass $course
     * @param \stdClass $session
     * @return string
     */
    private function resolve_v1_session_guid(\stdClass $course, \stdClass $session): string {
        $trainingguid = strtoupper((string) $course->ckls_uuid);
        $sessionuuid = strtoupper((string) $session->ckls_uuid);

        if ($trainingguid === '') {
            return $sessionuuid;
        }

        try {
            $v1 = new \local_ckls\api\v1_client();
            $sessions = $v1->get_training_sessions($trainingguid);
            foreach ($sessions as $v1session) {
                $guid = strtoupper((string) ($v1session['guid'] ?? ''));
                if ($guid !== '' && $guid === $sessionuuid) {
                    return $guid;
                }
            }
            foreach ($sessions as $v1session) {
                $guid = strtoupper((string) ($v1session['guid'] ?? ''));
                if ($guid !== '' && (int) ($v1session['id'] ?? 0) === (int) $session->ckls_id) {
                    return $guid;
                }
            }
        } catch (ckls_exception $e) {
            debugging('CKLS v1 session lookup failed, using stored UUID: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        return $sessionuuid;
    }

    /**
     * Map a Moodle language code to a CKLS language code.
     *
     * @param string $moodlelang
     * @return string
     */
    private function map_language(string $moodlelang): string {
        $map = [
            'en' => 'en-GB',
            'fr' => 'fr-FR',
            'es' => 'es-ES',
            'de' => 'de-DE',
        ];
        $short = strtok($moodlelang, '_');
        return $map[$short] ?? 'en-GB';
    }

    /**
     * Write a launch log record.
     *
     * @param array $data
     * @return void
     */
    private function log_launch(array $data): void {
        global $DB;
        $record = (object) $data;
        if (empty($record->action)) {
            $record->action = 'unknown';
        }
        $DB->insert_record('local_ckls_launch_log', $record);
    }
}

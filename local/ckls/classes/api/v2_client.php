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

namespace local_ckls\api;

use local_ckls\exception\ckls_exception;

/**
 * Client for the CKLS v2 API (training courses, sessions, learners).
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class v2_client extends http_client {
    /**
     * Paginate through a v2 collection endpoint.
     *
     * @param string $path
     * @param array $query
     * @param string $itemskey
     * @param int $pagesize
     * @return \Generator<int, array>
     */
    public function paginate(string $path, array $query = [], string $itemskey = 'items', int $pagesize = 100): \Generator {
        $offset = 0;
        do {
            $pagequery = array_merge($query, [
                'offset' => $offset,
                'size' => $pagesize,
            ]);
            $response = $this->get($path, $pagequery);
            $items = $response[$itemskey] ?? [];
            foreach ($items as $item) {
                yield $item;
            }
            $offset += $pagesize;
            if (count($items) < $pagesize) {
                break;
            }
            usleep(100000);
        } while (true);
    }

    /**
     * Fetch one page of a v2 collection endpoint.
     *
     * @param string $path
     * @param int $offset
     * @param int $size
     * @return array{items: array<int, array>, count: int}
     */
    public function get_page(string $path, int $offset, int $size): array {
        $response = $this->get($path, ['offset' => $offset, 'size' => $size]);
        return [
            'items' => $response['items'] ?? [],
            'count' => (int) ($response['count'] ?? 0),
        ];
    }

    /**
     * Check that the API answers by fetching one session with a fresh token.
     *
     * @return array{success: bool, sessioncount: int}
     */
    public function test_connection(): array {
        $this->auth->get_access_token(true);
        $response = $this->get(endpoints::TRAINING_SESSIONS, ['size' => 1, 'offset' => 0]);
        $items = $response['items'] ?? [];
        return [
            'success' => true,
            'sessioncount' => count($items),
        ];
    }

    /**
     * Find CKLS learners by email address.
     *
     * @param string $email
     * @return array
     */
    public function get_learners_by_email(string $email): array {
        return $this->get(endpoints::LEARNERS, ['email' => $email, 'size' => 1]);
    }

    /**
     * Create a CKLS learner.
     *
     * @param array $data
     * @return array
     */
    public function create_learner(array $data): array {
        return $this->post(endpoints::LEARNERS, $data);
    }

    /**
     * Get a learner's registrations for a session.
     *
     * @param int $learnerid
     * @param int $sessionid
     * @return array
     */
    public function get_registrations(int $learnerid, int $sessionid): array {
        return $this->get(endpoints::REGISTRATIONS, [
            'learnerId' => $learnerid,
            'trainingSessionId' => $sessionid,
            'size' => 10,
        ]);
    }

    /**
     * Register a learner for a session.
     *
     * @param string $sessionguid
     * @param string $learnerguid
     * @return array
     */
    public function register_session(string $sessionguid, string $learnerguid): array {
        return $this->post(endpoints::register_session(
            strtoupper($sessionguid),
            strtoupper($learnerguid)
        ));
    }

    /**
     * Get one training course by its v2 ID.
     *
     * @param int $courseid
     * @return array
     */
    public function get_training_course(int $courseid): array {
        return $this->get(endpoints::TRAINING_COURSE . '/' . $courseid);
    }

    /**
     * Get one training session by its v2 ID.
     *
     * @param int $sessionid
     * @return array
     */
    public function get_training_session(int $sessionid): array {
        return $this->get(endpoints::TRAINING_SESSIONS . '/' . $sessionid);
    }

    /**
     * List translation locales for a training session.
     *
     * @param int $sessionid
     * @return array<int, array<string, mixed>>
     */
    public function get_session_translations(int $sessionid): array {
        try {
            $response = $this->get(endpoints::session_translations($sessionid));
            return $response['items'] ?? [];
        } catch (ckls_exception $e) {
            if (preg_match('/\(404\)/', $e->getMessage())) {
                return [];
            }
            throw $e;
        }
    }

    /**
     * Find a v2 session by UUID (paginated scan with early exit).
     *
     * @param string $uuid
     * @param int $maxpages
     * @return array|null
     */
    public function find_session_by_uuid(string $uuid, int $maxpages = 30): ?array {
        $uuid = strtolower($uuid);
        $offset = 0;
        $pagesize = 100;
        for ($page = 0; $page < $maxpages; $page++) {
            $response = $this->get(endpoints::TRAINING_SESSIONS, [
                'offset' => $offset,
                'size' => $pagesize,
            ]);
            $items = $response['items'] ?? [];
            foreach ($items as $item) {
                if (strtolower($item['uuid'] ?? '') === $uuid) {
                    return $item;
                }
            }
            if (count($items) < $pagesize) {
                break;
            }
            $offset += $pagesize;
            usleep(100000);
        }
        return null;
    }
}

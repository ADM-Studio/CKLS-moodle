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

/**
 * Client for the CKLS v1 API (training search, sessions, registration).
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class v1_client extends http_client {
    /**
     * Search training courses via v1 API.
     *
     * @param array $filters title, code, type, status, guid, page, limit
     * @return array<int, array>
     */
    public function search_trainings(array $filters = []): array {
        $query = [];
        foreach (['title', 'code', 'type', 'status', 'guid', 'page', 'limit'] as $key) {
            if (!empty($filters[$key])) {
                $query[$key] = $filters[$key];
            }
        }
        if (empty($query['limit'])) {
            $query['limit'] = 20;
        }
        if (empty($query['page'])) {
            $query['page'] = 1;
        }

        $response = $this->get(endpoints::V1_TRAINING, $query);
        return $this->unwrap_value($response);
    }

    /**
     * Paginated v1 training list (all statuses when no status filter).
     *
     * @param int $page
     * @param int $limit
     * @param array $filters
     * @return array{items: array<int, array>, total_count: int, count: int}
     */
    public function list_trainings_page(int $page = 1, int $limit = 50, array $filters = []): array {
        $query = array_merge([
            'page' => max(1, $page),
            'limit' => max(1, $limit),
        ], $filters);

        $response = $this->get(endpoints::V1_TRAINING, $query);

        return [
            'items' => $this->unwrap_value($response),
            'total_count' => (int) ($response['totalCount'] ?? 0),
            'count' => (int) ($response['count'] ?? 0),
        ];
    }

    /**
     * Get a single training course by GUID.
     *
     * @param string $guid
     * @return array|null
     */
    public function get_training(string $guid): ?array {
        $items = $this->search_trainings(['guid' => $guid, 'limit' => 1]);
        return $items[0] ?? null;
    }

    /**
     * List sessions for a training course (v1, by training GUID).
     *
     * @param string $trainingguid
     * @return array<int, array>
     */
    public function get_training_sessions(string $trainingguid): array {
        $path = endpoints::V1_TRAINING . rawurlencode($trainingguid) . '/Session/';
        $response = $this->get($path);
        return $this->unwrap_value($response);
    }

    /**
     * Unwrap v1 envelope { value: [...] }.
     *
     * @param array $response
     * @return array<int, array>
     */
    private function unwrap_value(array $response): array {
        $value = $response['value'] ?? [];
        return is_array($value) ? $value : [];
    }
}

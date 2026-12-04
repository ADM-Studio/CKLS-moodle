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
 * Base HTTP client for authenticated CKLS API requests.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class http_client {
    /** @var auth Token provider. */
    protected auth $auth;
    /** @var bool Whether the current request was already retried after a 401. */
    protected bool $retried = false;

    /**
     * Constructor.
     *
     * @param auth|null $auth
     */
    public function __construct(?auth $auth = null) {
        $this->auth = $auth ?? new auth();
    }

    /**
     * Send a GET request to the CKLS API.
     *
     * @param string $path
     * @param array $query
     * @return array
     */
    public function get(string $path, array $query = []): array {
        return $this->request('GET', $path, $query);
    }

    /**
     * Send a POST request to the CKLS API.
     *
     * @param string $path
     * @param array $body
     * @return array
     */
    public function post(string $path, array $body = []): array {
        return $this->request('POST', $path, [], $body);
    }

    /**
     * Send a request, retrying once with a fresh token on 401.
     *
     * @param string $method
     * @param string $path
     * @param array $query
     * @param array $body
     * @return array
     */
    protected function request(string $method, string $path, array $query = [], array $body = []): array {
        $this->retried = false;
        return $this->do_request($method, $path, $query, $body, 0);
    }

    /**
     * Send one HTTP request and decode the JSON response.
     *
     * @param string $method
     * @param string $path
     * @param array $query
     * @param array $body
     * @param int $attempt
     * @return array
     */
    private function do_request(string $method, string $path, array $query = [], array $body = [], int $attempt = 0): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $token = $this->auth->get_access_token();
        $apibase = rtrim((string) get_config('local_ckls', 'api_base') ?: 'https://api.crossknowledge.com', '/');
        $platform = get_config('local_ckls', 'platform');
        $url = $apibase . $path;

        if ($method === 'GET' && !empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        $curl = new \curl();
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Platform: ' . $platform,
            'Authorization: Bearer ' . $token,
        ];
        $curl->setHeader($headers);
        $options = ['CURLOPT_TIMEOUT' => 60];

        if ($method === 'POST') {
            $response = $curl->post($url, json_encode($body), $options);
        } else {
            $response = $curl->get($url, [], $options);
        }

        $info = $curl->get_info();
        $status = (int) ($info['http_code'] ?? 0);

        if ($response === false) {
            throw new ckls_exception('CKLS request failed: ' . ($curl->error ?? 'unknown error'));
        }

        $decoded = json_decode($response, true);

        if ($status === 401 && !$this->retried) {
            $this->retried = true;
            $this->auth->clear_tokens();
            $this->auth->get_access_token(true);
            return $this->do_request($method, $path, $query, $body, $attempt);
        }

        if (in_array($status, [429, 502, 503], true) && $attempt < 3) {
            $wait = max(30, (int) ($decoded['retry_after'] ?? 0)) * ($attempt + 1);
            sleep($wait);
            return $this->do_request($method, $path, $query, $body, $attempt + 1);
        }

        if ($status === 204 && strpos($path, '/Register/') !== false) {
            throw new ckls_exception('CKLS registration failed: session or learner GUID not found.');
        }

        if ($status >= 400) {
            $message = is_array($decoded) ? ($decoded['message'] ?? json_encode($decoded)) : $response;
            throw new ckls_exception("CKLS API error ({$status}): {$message}");
        }

        return is_array($decoded) ? $decoded : [];
    }
}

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
 * Obtains and caches JWT tokens for the CKLS API.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class auth {
    /** @var int Seconds before expiry at which a token is treated as expired. */
    private const TOKEN_BUFFER = 60;

    /**
     * Return a valid access token, refreshing or logging in when needed.
     *
     * @param bool $forcerefresh
     * @return string
     */
    public function get_access_token(bool $forcerefresh = false): string {
        if (!$forcerefresh) {
            $token = get_config('local_ckls', 'access_token');
            $expires = (int) get_config('local_ckls', 'token_expires');
            if (!empty($token) && $expires > (time() + self::TOKEN_BUFFER)) {
                return $token;
            }
            $refresh = get_config('local_ckls', 'refresh_token');
            if (!empty($refresh)) {
                try {
                    return $this->refresh_token($refresh);
                } catch (ckls_exception $e) {
                    debugging('CKLS token refresh failed, logging in again: ' . $e->getMessage(), DEBUG_DEVELOPER);
                }
            }
        }
        return $this->login();
    }

    /**
     * Forget the stored access and refresh tokens.
     *
     * @return void
     */
    public function clear_tokens(): void {
        unset_config('access_token', 'local_ckls');
        unset_config('refresh_token', 'local_ckls');
        unset_config('token_expires', 'local_ckls');
    }

    /**
     * Log in to the CKLS JWT endpoint with the configured admin credentials.
     *
     * @return string
     */
    private function login(): string {
        $login = get_config('local_ckls', 'jwt_login');
        $password = get_config('local_ckls', 'jwt_password');
        $platform = get_config('local_ckls', 'platform');

        if (empty($login) || empty($password) || empty($platform)) {
            throw new ckls_exception('CKLS credentials are not configured.');
        }

        $response = $this->raw_request(
            endpoints::JWT_LOGIN,
            'POST',
            [
                'login' => $login,
                'password' => $password,
                'role' => 'ck/admin',
            ],
            false
        );

        return $this->store_tokens($response);
    }

    /**
     * Exchange a refresh token for a new access token.
     *
     * @param string $refreshtoken
     * @return string
     */
    private function refresh_token(string $refreshtoken): string {
        $response = $this->raw_request(
            endpoints::JWT_REFRESH,
            'POST',
            ['refreshToken' => $refreshtoken],
            false
        );

        if (empty($response['accessToken'])) {
            throw new ckls_exception('CKLS token refresh failed.');
        }

        set_config('access_token', $response['accessToken'], 'local_ckls');
        set_config('token_expires', $this->extract_expiry($response['accessToken']), 'local_ckls');

        if (!empty($response['refreshToken'])) {
            set_config('refresh_token', $response['refreshToken'], 'local_ckls');
        }

        return $response['accessToken'];
    }

    /**
     * Store tokens returned by the CKLS JWT endpoints.
     *
     * @param array $response
     * @return string
     */
    private function store_tokens(array $response): string {
        if (empty($response['accessToken'])) {
            throw new ckls_exception('CKLS login did not return an access token.');
        }

        set_config('access_token', $response['accessToken'], 'local_ckls');
        set_config('token_expires', $this->extract_expiry($response['accessToken']), 'local_ckls');

        if (!empty($response['refreshToken'])) {
            set_config('refresh_token', $response['refreshToken'], 'local_ckls');
        }

        return $response['accessToken'];
    }

    /**
     * Decode JWT exp claim without verification (expiry hint only).
     *
     * @param string $token
     * @return int
     */
    private function extract_expiry(string $token): int {
        $parts = explode('.', $token);
        if (count($parts) < 2) {
            return time() + 3600;
        }
        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        if (!empty($payload['exp'])) {
            return (int) $payload['exp'];
        }
        return time() + 3600;
    }

    /**
     * Low-level auth request without bearer token.
     *
     * @param string $path
     * @param string $method
     * @param array $body
     * @param bool $useauth
     * @return array
     */
    public function raw_request(string $path, string $method, array $body, bool $useauth = false): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $apibase = rtrim((string) get_config('local_ckls', 'api_base') ?: 'https://api.crossknowledge.com', '/');
        $platform = get_config('local_ckls', 'platform');
        $url = $apibase . $path;

        $curl = new \curl();
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Platform: ' . $platform,
        ];

        if ($useauth) {
            $headers[] = 'Authorization: Bearer ' . get_config('local_ckls', 'access_token');
        }

        $curl->setHeader($headers);
        $options = ['CURLOPT_TIMEOUT' => 30];

        if ($method === 'POST') {
            $response = $curl->post($url, json_encode($body), $options);
        } else {
            $response = $curl->get($url, $body, $options);
        }

        $info = $curl->get_info();
        $status = (int) ($info['http_code'] ?? 0);

        if ($response === false) {
            throw new ckls_exception('CKLS request failed: ' . ($curl->error ?? 'unknown error'));
        }

        $decoded = json_decode($response, true);
        if ($status >= 400) {
            $message = is_array($decoded) ? ($decoded['message'] ?? json_encode($decoded)) : $response;
            throw new ckls_exception("CKLS API error ({$status}): {$message}");
        }

        return is_array($decoded) ? $decoded : [];
    }
}

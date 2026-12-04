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

namespace local_ckls\sso;

use stdClass;

/**
 * Builds signed CKLS SSO SmartLinks.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class link_builder {
    /**
     * Build learner profile fields shared by API provisioning and SSO URL.
     *
     * @param stdClass $user
     * @return array{candidate_login: string, email: string, firstname: string, name: string, group_id: int}
     */
    public function build_user_profile(stdClass $user): array {
        $groupid = (int) get_config('local_ckls', 'default_entity_id');

        return [
            'candidate_login' => $this->resolve_login($user),
            'email' => (string) $user->email,
            'firstname' => (string) $user->firstname,
            'name' => (string) $user->lastname,
            'group_id' => $groupid,
        ];
    }

    /**
     * Build ordered SSO parameter string used for hash (plain text, trailing slash).
     *
     * @param int $trainingid
     * @param int $sessionid
     * @param array $profile
     * @return string
     */
    public function build_param_string(int $trainingid, int $sessionid, array $profile): string {
        $segments = $this->build_segments($trainingid, $sessionid, $profile);
        return $this->segments_to_hash_string($segments);
    }

    /**
     * Compute SHA512 hash for SSO SmartLink.
     *
     * @param string $paramstring
     * @return string
     */
    public function build_hash(string $paramstring): string {
        $apikey = (string) get_config('local_ckls', 'sso_api_key');
        return hash('sha512', $apikey . $paramstring);
    }

    /**
     * Build full CKLS SSO SmartLink URL.
     *
     * @param int $trainingid
     * @param int $sessionid
     * @param array $profile
     * @return string
     */
    public function build_url(int $trainingid, int $sessionid, array $profile): string {
        $platform = get_config('local_ckls', 'platform');
        $segments = $this->build_segments($trainingid, $sessionid, $profile);
        $paramstring = $this->segments_to_hash_string($segments);
        $hash = $this->build_hash($paramstring);
        $path = $this->segments_to_path($segments);

        return 'https://' . $platform . '/sso/' . $path . 'hash/' . $hash . '/';
    }

    /**
     * Resolve CKLS candidate_login from Moodle user based on configured strategy.
     *
     * @param stdClass $user
     * @return string
     */
    public function resolve_login(stdClass $user): string {
        $strategy = get_config('local_ckls', 'learner_login_strategy') ?: 'email';

        switch ($strategy) {
            case 'username':
                return $user->username;
            case 'moodle_id':
                return 'moodle_' . $user->id;
            case 'email':
            default:
                return $user->email;
        }
    }

    /**
     * Build the ordered SSO path segments.
     *
     * @param array{candidate_login: string, email: string, firstname: string, name: string, group_id: int} $profile
     * @param int $trainingid
     * @param int $sessionid
     * @return list<string>
     */
    private function build_segments(int $trainingid, int $sessionid, array $profile): array {
        $segments = [
            'training', (string) $trainingid,
            'session', (string) $sessionid,
            'enroll', 'yes',
            'register', 'yes',
            'name', $profile['name'],
            'firstname', $profile['firstname'],
            'candidate_login', $profile['candidate_login'],
            'email', $profile['email'],
            'hide_navigation', 'yes',
            'group_id', (string) $profile['group_id'],
        ];

        $debugmode = trim((string) get_config('local_ckls', 'sso_debugmode'));
        if ($debugmode !== '') {
            $segments[] = 'debugmode';
            $segments[] = $debugmode;
        }

        if ($this->use_timestamp()) {
            $ttl = (int) get_config('local_ckls', 'sso_link_ttl_minutes') ?: 5;
            $ts = gmdate('Y-m-d') . 'T' . gmdate('H:i:s') . 'Z-PT' . $ttl . 'M';
            $segments[] = 'ts';
            $segments[] = $ts;
        }

        return $segments;
    }

    /**
     * Whether SSO links include an expiry timestamp.
     *
     * @return bool
     */
    private function use_timestamp(): bool {
        return (bool) get_config('local_ckls', 'sso_use_timestamp');
    }

    /**
     * Plain parameter string for hash input per CKLS spec.
     *
     * @param array $segments
     * @return string
     */
    private function segments_to_hash_string(array $segments): string {
        $parts = [];
        for ($i = 0; $i < count($segments); $i += 2) {
            $parts[] = $segments[$i] . '/' . ($segments[$i + 1] ?? '');
        }
        return implode('/', $parts) . '/';
    }

    /**
     * URL path segments (pretty URL format).
     *
     * @param array $segments
     * @return string
     */
    private function segments_to_path(array $segments): string {
        $parts = [];
        for ($i = 0; $i < count($segments); $i += 2) {
            $key = $segments[$i];
            $value = $segments[$i + 1] ?? '';
            $parts[] = rawurlencode($key) . '/' . rawurlencode($value);
        }
        return implode('/', $parts) . '/';
    }
}

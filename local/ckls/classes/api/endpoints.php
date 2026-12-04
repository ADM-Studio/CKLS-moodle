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
 * CKLS API endpoint paths and URL helpers.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class endpoints {
    /** @var string JWT login endpoint. */
    public const JWT_LOGIN = '/v2/jwt/login';
    /** @var string JWT refresh endpoint. */
    public const JWT_REFRESH = '/v2/jwt/refresh';
    /** @var string Learners endpoint. */
    public const LEARNERS = '/v2/learners';
    /** @var string Registrations endpoint. */
    public const REGISTRATIONS = '/v2/registrations';
    /** @var string Training sessions endpoint. */
    public const TRAINING_SESSIONS = '/v2/training-sessions';
    /** @var string Training courses endpoint. */
    public const TRAINING_COURSE = '/v2/training-courses';
    /** @var string v1 Training endpoint. */
    public const V1_TRAINING = '/v1/Training/';

    /** v1 status code to v2 status string. */
    private const V1_STATUS_MAP = [
        'P' => 'PUBLISHED',
        'C' => 'DRAFT',
        'A' => 'ARCHIVED',
    ];

    /** v1 modality to v2 type string. */
    private const V1_TYPE_MAP = [
        'blended' => 'BLENDED',
        'blendedx' => 'BLENDEDX',
        'elearning' => 'ELEARNING',
        'learningchannel' => 'LEARNING_CHANNEL',
        'knowledgecommunity' => 'KNOWLEDGE_COMMUNITY',
        'learningfeed' => 'LEARNING_FEED',
        'campus' => 'CAMPUS',
        'guided' => 'GUIDED',
        'program' => 'PROGRAM',
    ];

    /**
     * Build v2 session translations path.
     *
     * @param int $sessionid
     * @return string
     */
    public static function session_translations(int $sessionid): string {
        return self::TRAINING_SESSIONS . '/' . $sessionid . '/translations';
    }

    /**
     * Build v1 session registration path.
     *
     * @param string $sessionuuid
     * @param string $learneruuid
     * @return string
     */
    public static function register_session(string $sessionuuid, string $learneruuid): string {
        return '/v1/Session/' . rawurlencode($sessionuuid) . '/Register/' . rawurlencode($learneruuid) . '/';
    }

    /**
     * Extract numeric course ID from a CKLS HAL self link.
     *
     * @param string|null $href
     * @return int|null
     */
    public static function extract_id_from_link(?string $href): ?int {
        if (empty($href)) {
            return null;
        }
        if (preg_match('#/training-courses/(\d+)#', $href, $matches)) {
            return (int) $matches[1];
        }
        if (preg_match('#/(\d+)/?$#', $href, $matches)) {
            return (int) $matches[1];
        }
        return null;
    }

    /**
     * Extract parent course ID from a v2 session payload.
     *
     * @param array $sessiondata
     * @return int|null
     */
    public static function extract_course_id_from_session(array $sessiondata): ?int {
        if (!empty($sessiondata['trainingCourse']['id'])) {
            return (int) $sessiondata['trainingCourse']['id'];
        }
        $href = $sessiondata['trainingCourse']['_links']['self']['href'] ?? null;
        return self::extract_id_from_link($href);
    }

    /**
     * Map v1 status code to v2 status string.
     *
     * @param string|null $status
     * @return string|null
     */
    public static function map_v1_status(?string $status): ?string {
        if ($status === null) {
            return null;
        }
        return self::V1_STATUS_MAP[strtoupper($status)] ?? $status;
    }

    /**
     * Map v1 modality/type to v2 type string.
     *
     * @param string|null $type
     * @return string|null
     */
    public static function map_v1_type(?string $type): ?string {
        if ($type === null) {
            return null;
        }
        $key = strtolower(str_replace([' ', '_', '-'], '', $type));
        return self::V1_TYPE_MAP[$key] ?? strtoupper($type);
    }

    /**
     * Parse ISO 8601 datetime to Unix timestamp.
     *
     * @param string|null $value
     * @return int|null
     */
    public static function parse_datetime(?string $value): ?int {
        if (empty($value)) {
            return null;
        }
        $timestamp = strtotime($value);
        return $timestamp === false ? null : $timestamp;
    }

    /**
     * Parse v1 date (YYYY-MM-DD) to Unix timestamp.
     *
     * @param string|null $value
     * @return int|null
     */
    public static function parse_v1_date(?string $value): ?int {
        if (empty($value)) {
            return null;
        }
        $timestamp = strtotime($value);
        return $timestamp === false ? null : $timestamp;
    }
}

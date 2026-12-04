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

namespace mod_ckls\sync;

use local_ckls\api\auth;
use local_ckls\api\v1_client;
use local_ckls\api\v2_client;
use local_ckls\output\course_card_formatter;

/**
 * Fills Moodle course metadata from the linked CKLS training.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_metadata_sync {
    /** @var int Maximum course short name length. */
    private const SHORTNAME_MAX_LENGTH = 100;
    /** @var int Maximum course full name length. */
    private const FULLNAME_MAX_LENGTH = 254;
    /** @var string Short name used when the title gives an empty slug. */
    private const SHORTNAME_FALLBACK = 'ckls-course';

    /**
     * Sync Moodle course metadata from linked CKLS training data (single-activity only).
     *
     * Full name and short name are always updated from the training title on save.
     * Summary and course image are filled only when empty.
     *
     * @param int $moodlecourseid
     * @param int $cklssessionid
     * @return void
     */
    public static function sync_for_activity(int $moodlecourseid, int $cklssessionid): void {
        global $DB, $CFG;

        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->libdir . '/filelib.php');
        require_once(__DIR__ . '/../../lib.php');

        $course = $DB->get_record('course', ['id' => $moodlecourseid], '*', IGNORE_MISSING);
        if (!$course || $course->format !== 'singleactivity') {
            return;
        }

        $instance = (object) ['ckls_sessionid' => $cklssessionid];
        try {
            [$session, $cklscourse] = mod_ckls_resolve_linked_records($instance);
        } catch (\Throwable $e) {
            return;
        }

        self::sync_summary($course, $cklscourse);
        self::sync_course_image($course, $cklscourse);
        self::sync_course_names($course, $cklscourse);
    }

    /**
     * Build a Moodle-safe shortname slug from a training title.
     *
     * @param string $title
     * @return string
     */
    public static function build_shortname_from_title(string $title): string {
        $title = trim($title);
        if ($title === '') {
            return self::SHORTNAME_FALLBACK;
        }

        $slug = \core_text::convert($title, 'utf-8');
        $slug = \core_text::strtolower($slug);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        $slug = \core_text::substr($slug, 0, self::SHORTNAME_MAX_LENGTH);

        return $slug !== '' ? $slug : self::SHORTNAME_FALLBACK;
    }

    /**
     * Build a site-unique shortname slug from a training title.
     *
     * @param string $title
     * @param int $courseid
     * @return string
     */
    public static function build_unique_shortname(string $title, int $courseid): string {
        global $DB;

        $base = self::build_shortname_from_title($title);
        if (!$DB->record_exists_select('course', 'shortname = ? AND id <> ?', [$base, $courseid])) {
            return $base;
        }

        $suffix = '-' . $courseid;
        $maxbase = self::SHORTNAME_MAX_LENGTH - strlen($suffix);
        if ($maxbase < 1) {
            return \core_text::substr((string) $courseid, 0, self::SHORTNAME_MAX_LENGTH);
        }

        return \core_text::substr($base, 0, $maxbase) . $suffix;
    }

    /**
     * Store binary image data as the Moodle course overview file.
     *
     * @param int $courseid
     * @param string $content
     * @param string $filename
     * @return bool True when a valid overview image was stored.
     */
    public static function store_overview_image(int $courseid, string $content, string $filename): bool {
        global $CFG;

        require_once($CFG->dirroot . '/course/lib.php');

        if ($content === '' || !course_overviewfiles_options($courseid)) {
            return false;
        }

        $course = get_course($courseid);
        if (course_get_courseimage($course) !== null) {
            return false;
        }

        $filename = clean_param($filename, PARAM_FILE);
        if ($filename === '') {
            $filename = 'thumbnail.jpg';
        }

        $context = \context_course::instance($courseid);
        $fs = get_file_storage();

        try {
            $fs->create_file_from_string((object) [
                'contextid' => $context->id,
                'component' => 'course',
                'filearea' => 'overviewfiles',
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $filename,
            ], $content);
            return course_get_courseimage(get_course($courseid)) !== null;
        } catch (\Throwable $e) {
            debugging('mod_ckls: failed to store course overview image: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Resolve the best available training thumbnail URL (DB, v2, then v1).
     *
     * @param \stdClass $cklscourse
     * @return string
     */
    public static function resolve_picture_url(\stdClass $cklscourse): string {
        $url = trim((string) ($cklscourse->pictureurl ?? ''));
        if ($url !== '') {
            return $url;
        }

        $cklsid = (int) ($cklscourse->ckls_id ?? 0);
        if ($cklsid > 0) {
            try {
                $v2 = (new v2_client())->get_training_course($cklsid);
                $url = trim((string) ($v2['pictureUrl'] ?? ''));
                if ($url !== '') {
                    return $url;
                }
            } catch (\Throwable $e) {
                debugging('mod_ckls: v2 picture lookup failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        $guid = strtoupper(trim((string) ($cklscourse->ckls_uuid ?? '')));
        if ($guid !== '') {
            try {
                $v1 = (new v1_client())->get_training($guid);
                if ($v1 !== null) {
                    $url = course_card_formatter::extract_v1_picture_url($v1);
                    if ($url !== '') {
                        return $url;
                    }
                }
            } catch (\Throwable $e) {
                debugging('mod_ckls: v1 picture lookup failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        return '';
    }

    /**
     * Guess a Moodle-safe overview filename from a thumbnail URL.
     *
     * @param string $url
     * @return string
     */
    public static function guess_overview_filename(string $url): string {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        $basename = basename($path);
        if ($basename !== '' && preg_match('/\.(jpe?g|png|gif|webp)$/i', $basename)) {
            $clean = clean_param($basename, PARAM_FILE);
            if ($clean !== '') {
                return $clean;
            }
        }
        return 'thumbnail.jpg';
    }

    /**
     * Set the course full and short names from the training title.
     *
     * @param \stdClass $course
     * @param \stdClass $cklscourse
     * @return void
     */
    private static function sync_course_names(\stdClass $course, \stdClass $cklscourse): void {
        $title = trim((string) ($cklscourse->title ?? ''));
        if ($title === '') {
            return;
        }

        $fullname = \core_text::substr($title, 0, self::FULLNAME_MAX_LENGTH);
        $shortname = self::build_unique_shortname($title, (int) $course->id);

        if ($course->fullname === $fullname && $course->shortname === $shortname) {
            return;
        }

        try {
            update_course((object) [
                'id' => (int) $course->id,
                'fullname' => $fullname,
                'shortname' => $shortname,
            ]);
        } catch (\Throwable $e) {
            debugging('mod_ckls: failed to sync course names: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Fill an empty course summary from the training description.
     *
     * @param \stdClass $course
     * @param \stdClass $cklscourse
     * @return void
     */
    private static function sync_summary(\stdClass $course, \stdClass $cklscourse): void {
        if (trim(strip_tags($course->summary ?? '')) !== '') {
            return;
        }

        $description = trim((string) ($cklscourse->description ?? ''));
        if ($description === '') {
            return;
        }

        update_course((object) [
            'id' => (int) $course->id,
            'summary' => $description,
            'summaryformat' => FORMAT_HTML,
        ]);
    }

    /**
     * Fill an empty course image from the training picture.
     *
     * @param \stdClass $course
     * @param \stdClass $cklscourse
     * @return void
     */
    private static function sync_course_image(\stdClass $course, \stdClass $cklscourse): void {
        global $DB;

        if (course_get_courseimage($course) !== null) {
            return;
        }

        $pictureurl = self::resolve_picture_url($cklscourse);
        if ($pictureurl === '') {
            return;
        }

        $storedurl = trim((string) ($cklscourse->pictureurl ?? ''));
        if ($pictureurl !== $storedurl && !empty($cklscourse->id)) {
            $DB->set_field('local_ckls_course', 'pictureurl', $pictureurl, ['id' => (int) $cklscourse->id]);
        }

        $content = self::download_picture_content($pictureurl);
        if ($content === null) {
            debugging('mod_ckls: failed to download course image from CKLS: ' . $pictureurl, DEBUG_DEVELOPER);
            return;
        }

        self::store_overview_image((int) $course->id, $content, self::guess_overview_filename($pictureurl));
    }

    /**
     * Download a training picture.
     *
     * @param string $url
     * @return string|null Raw image bytes, or null on failure.
     */
    private static function download_picture_content(string $url): ?string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $headers = self::build_download_headers($url);
        $content = download_file_content($url, $headers, null, false, 60, 20, false, null, false);
        if ($content !== false && $content !== '') {
            return $content;
        }

        if ($headers !== null) {
            $content = download_file_content($url, null, null, false, 60, 20, false, null, false);
            if ($content !== false && $content !== '') {
                return $content;
            }
        }

        return null;
    }

    /**
     * HTTP headers for downloading a picture.
     *
     * @param string $url
     * @return array<int, string>|null HTTP headers for authenticated CKLS downloads.
     */
    private static function build_download_headers(string $url): ?array {
        if (!self::url_requires_ckls_auth($url)) {
            return null;
        }

        try {
            $token = (new auth())->get_access_token();
            return ['Authorization: Bearer ' . $token];
        } catch (\Throwable $e) {
            debugging('mod_ckls: CKLS auth unavailable for image download: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return null;
        }
    }

    /**
     * Whether a picture URL is served by the CKLS API and needs a token.
     *
     * @param string $url
     * @return bool
     */
    private static function url_requires_ckls_auth(string $url): bool {
        $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
        if ($host === '') {
            return false;
        }

        if (str_contains($host, 'crossknowledge.com')) {
            return true;
        }

        $platform = parse_url((string) get_config('local_ckls', 'platform'), PHP_URL_HOST);
        if (!empty($platform) && strcasecmp($host, (string) $platform) === 0) {
            return true;
        }

        $apibase = get_config('local_ckls', 'api_base') ?: 'https://api.crossknowledge.com';
        $apihost = parse_url($apibase, PHP_URL_HOST);
        if (!empty($apihost) && strcasecmp($host, (string) $apihost) === 0) {
            return true;
        }

        return false;
    }
}

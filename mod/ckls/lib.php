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

/**
 * Library of functions for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Vertical training card. */
define('CKLS_DISPLAY_DEFAULT', 0);
/** Horizontal training card. */
define('CKLS_DISPLAY_HORIZONTAL', 1);
/** Compact single-row card. */
define('CKLS_DISPLAY_COMPACT', 2);
/** Standard Moodle activity link only. */
define('CKLS_DISPLAY_LINK', 3);

/**
 * Display style options for the activity settings form.
 *
 * @return array<int, string>
 */
function ckls_get_display_styles(): array {
    return [
        CKLS_DISPLAY_DEFAULT => get_string('displaystyle_default', 'ckls'),
        CKLS_DISPLAY_HORIZONTAL => get_string('displaystyle_horizontal', 'ckls'),
        CKLS_DISPLAY_COMPACT => get_string('displaystyle_compact', 'ckls'),
        CKLS_DISPLAY_LINK => get_string('displaystyle_link', 'ckls'),
    ];
}

/**
 * Map stored display style to course card variant name.
 *
 * @param int $style One of the CKLS_DISPLAY_* constants
 * @return string
 */
function ckls_display_style_to_variant(int $style): string {
    switch ($style) {
        case CKLS_DISPLAY_HORIZONTAL:
            return 'horizontal';
        case CKLS_DISPLAY_COMPACT:
            return 'compact';
        case CKLS_DISPLAY_LINK:
            return 'link';
        default:
            return 'default';
    }
}

/**
 * Whether the selected display style is the plain activity link.
 *
 * @param int $displaystyle One of the CKLS_DISPLAY_* constants
 * @return bool
 */
function mod_ckls_display_style_is_link(int $displaystyle): bool {
    return $displaystyle === CKLS_DISPLAY_LINK;
}

/**
 * Whether the activity form / course page should render the training card preview.
 *
 * @param int $displaystyle One of the CKLS_DISPLAY_* constants
 * @param int $showoncoursepage 1 when the card replaces the activity link
 * @return bool
 */
function mod_ckls_preview_shows_card(int $displaystyle, int $showoncoursepage): bool {
    if (mod_ckls_display_style_is_link($displaystyle)) {
        return false;
    }
    return $showoncoursepage === 1;
}

/**
 * Whether the course page should render the inline training card.
 *
 * @param \stdClass $instance ckls activity instance row
 * @return bool
 */
function mod_ckls_instance_shows_card_on_coursepage(\stdClass $instance): bool {
    if (mod_ckls_display_style_is_link((int) ($instance->displaystyle ?? CKLS_DISPLAY_DEFAULT))) {
        return false;
    }
    return mod_ckls_instance_showoncoursepage($instance);
}

/**
 * Whether the activity still points to an existing local CKLS session and course.
 *
 * Restored activities can be unlinked when the session is not in this site's library.
 *
 * @param \stdClass $instance ckls row with ckls_sessionid
 * @return bool
 */
function mod_ckls_has_linked_session(\stdClass $instance): bool {
    global $DB;

    if (empty($instance->ckls_sessionid)) {
        return false;
    }
    $sql = "SELECT 1
              FROM {local_ckls_session} s
              JOIN {local_ckls_course} c ON c.id = s.courseid
             WHERE s.id = :sessionid";
    return $DB->record_exists_sql($sql, ['sessionid' => (int) $instance->ckls_sessionid]);
}

/**
 * Resolve linked CKLS session and course records for an activity instance.
 *
 * @param \stdClass $instance ckls row with ckls_sessionid
 * @return array{0: \stdClass, 1: \stdClass} session, cklscourse
 */
function mod_ckls_resolve_linked_records(\stdClass $instance): array {
    global $DB;

    $session = $DB->get_record('local_ckls_session', ['id' => $instance->ckls_sessionid], '*', MUST_EXIST);
    $cklscourse = $DB->get_record('local_ckls_course', ['id' => $session->courseid], '*', MUST_EXIST);

    return [$session, $cklscourse];
}

/**
 * Resolve activity display name from linked CKLS training course title.
 *
 * @param \stdClass $data Form data with ckls_sessionid
 * @return string
 */
function mod_ckls_sync_activity_name(\stdClass $data): string {
    global $DB;

    if (empty($data->ckls_sessionid)) {
        throw new moodle_exception('errornosession', 'ckls');
    }

    $session = $DB->get_record('local_ckls_session', ['id' => (int) $data->ckls_sessionid], 'courseid', MUST_EXIST);
    $cklscourse = $DB->get_record('local_ckls_course', ['id' => $session->courseid], 'title', MUST_EXIST);

    return \core_text::substr($cklscourse->title, 0, 255);
}

/**
 * Sync Moodle course metadata from linked CKLS training (single-activity courses only).
 *
 * Full name and short name are always updated from the training title on save.
 * Summary and course image are filled only when empty.
 *
 * @param int $courseid Moodle course id
 * @param int $sessionid Local CKLS session id
 * @return void
 */
function mod_ckls_sync_course_metadata(int $courseid, int $sessionid): void {
    \mod_ckls\sync\course_metadata_sync::sync_for_activity($courseid, $sessionid);
}

/**
 * Whether the activity should open CKLS training in a new browser tab.
 *
 * @param \stdClass $instance ckls activity instance row
 * @return bool
 */
function mod_ckls_instance_openinnewtab(\stdClass $instance): bool {
    return (int) ($instance->openinnewtab ?? 0) === 1;
}

/**
 * Build card CTA options for an activity instance (view vs launch URL, new tab).
 *
 * @param \stdClass $instance ckls activity instance row
 * @param int $sessionid Local CKLS session id
 * @param int $coursemoduleid Course module id
 * @return array{showcta: bool, ctaurl: string, openinnewtab: bool, ctalabel: string}
 */
function mod_ckls_build_card_cta_options(\stdClass $instance, int $sessionid, int $coursemoduleid): array {
    $openinnewtab = mod_ckls_instance_openinnewtab($instance);
    if ($openinnewtab) {
        $url = mod_ckls_build_launch_url($sessionid, $coursemoduleid);
    } else {
        $url = mod_ckls_build_view_url($coursemoduleid);
    }

    return [
        'showcta' => true,
        'ctaurl' => $url->out(false),
        'openinnewtab' => $openinnewtab,
        'ctalabel' => get_string('access_training', 'local_ckls'),
    ];
}

/**
 * Build launch URL for an activity instance.
 *
 * @param int $sessionid Local CKLS session id
 * @param int $cmid Course module id
 * @return \moodle_url
 */
function mod_ckls_build_launch_url(int $sessionid, int $cmid): \moodle_url {
    return new \moodle_url('/local/ckls/launch.php', [
        'sessionid' => $sessionid,
        'cmid' => $cmid,
        'sesskey' => sesskey(),
    ]);
}

/**
 * Activity view URL used for course-page CTAs (sesskey applied at redirect time).
 *
 * @param int $cmid Course module id
 * @return \moodle_url
 */
function mod_ckls_build_view_url(int $cmid): \moodle_url {
    return new \moodle_url('/mod/ckls/view.php', ['id' => $cmid]);
}

/**
 * Render the training card for an activity on the course page.
 *
 * @param \stdClass $instance ckls activity instance row
 * @param int $coursemoduleid Course module id
 * @return string
 */
function mod_ckls_render_activity_card_html(\stdClass $instance, int $coursemoduleid): string {
    global $OUTPUT, $CFG;

    require_once($CFG->dirroot . '/local/ckls/lib.php');

    // Do not call get_coursemodule_from_id() or change PAGE context here when invoked
    // from ckls_cm_info_view() while cm_info is building view data (MDL-41074).
    [$session, $cklscourse] = mod_ckls_resolve_linked_records($instance);
    $ctaoptions = mod_ckls_build_card_cta_options($instance, (int) $session->id, $coursemoduleid);

    $cardcontext = \mod_ckls\output\activity_card_builder::build($instance, $session, $cklscourse, array_merge([
        'forcoursepage' => true,
        'extraclass' => 'local-ckls-activity-oncourse',
    ], $ctaoptions));

    return $OUTPUT->render_from_template('mod_ckls/activity_card', $cardcontext);
}

/**
 * Render a Moodle-style activity link preview for link-only display.
 *
 * @param string $activityname Activity name
 * @return string
 */
function mod_ckls_render_form_preview_link_html(string $activityname): string {
    global $OUTPUT;

    $icon = $OUTPUT->pix_icon('monologo', '', 'ckls', ['class' => 'icon activityicon']);
    $label = html_writer::span($icon, 'activity-icon me-2');
    $label .= html_writer::span(format_string($activityname), 'instancename fw-semibold');

    return html_writer::div($label, 'local-ckls-preview-link activity modtype_ckls d-flex align-items-center');
}

/**
 * Render activity card HTML for the settings form preview (disabled CTA, course-page styling).
 *
 * @param int $sessionid Local CKLS session id
 * @param int $displaystyle One of the CKLS_DISPLAY_* constants
 * @param bool $showcta Whether to show the (disabled) access button
 * @return string
 */
function mod_ckls_render_form_preview_card_html(int $sessionid, int $displaystyle, bool $showcta = true): string {
    global $OUTPUT, $DB, $CFG;

    require_once($CFG->dirroot . '/local/ckls/lib.php');

    $session = $DB->get_record('local_ckls_session', ['id' => $sessionid], '*', MUST_EXIST);
    $cklscourse = $DB->get_record('local_ckls_course', ['id' => $session->courseid], '*', MUST_EXIST);

    $instance = (object) [
        'displaystyle' => $displaystyle,
        'ckls_sessionid' => $sessionid,
    ];

    $options = [
        'extraclass' => 'local-ckls-activity-oncourse',
        'forcoursepage' => true,
        'ctadisabled' => true,
        'ctadisabledtitle' => get_string('preview_cta_disabled_help', 'ckls'),
    ];
    if ($showcta) {
        $options['showcta'] = true;
        $options['ctalabel'] = get_string('access_training', 'local_ckls');
    }

    $cardcontext = \mod_ckls\output\activity_card_builder::build($instance, $session, $cklscourse, $options);

    return $OUTPUT->render_from_template('mod_ckls/activity_card', $cardcontext);
}

/**
 * Render form preview HTML matching the course-page display (card or activity link).
 *
 * @param int $sessionid Local CKLS session id
 * @param int $displaystyle One of the CKLS_DISPLAY_* constants
 * @param int $showoncoursepage 1 when the card replaces the activity link
 * @param string $activityname Activity name; defaults to the training title
 * @return string
 */
function mod_ckls_render_form_preview_html(
    int $sessionid,
    int $displaystyle,
    int $showoncoursepage = 1,
    string $activityname = ''
): string {
    global $DB;

    if (!mod_ckls_preview_shows_card($displaystyle, $showoncoursepage)) {
        if ($activityname === '') {
            $session = $DB->get_record('local_ckls_session', ['id' => $sessionid], 'courseid', MUST_EXIST);
            $cklscourse = $DB->get_record('local_ckls_course', ['id' => $session->courseid], 'title', MUST_EXIST);
            $activityname = $cklscourse->title;
        }
        return mod_ckls_render_form_preview_link_html($activityname);
    }

    return mod_ckls_render_form_preview_card_html($sessionid, $displaystyle);
}

/**
 * Whether the training card replaces the activity link on the course page.
 *
 * @param \stdClass $instance ckls activity instance row
 * @return bool
 */
function mod_ckls_instance_showoncoursepage(\stdClass $instance): bool {
    return (int) ($instance->showoncoursepage ?? 1) === 1;
}

/**
 * Features supported by this module.
 *
 * @param string $feature FEATURE_* constant
 * @return mixed True or false for boolean features, a value for others, null if unknown
 */
function ckls_supports(string $feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
        case FEATURE_GRADE_HAS_GRADE:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * Create a new activity instance.
 *
 * @param \stdClass $data Form data
 * @param \moodleform_mod|null $mform
 * @return int New instance id
 */
function ckls_add_instance(\stdClass $data, $mform = null) {
    global $DB, $CFG;

    require_once($CFG->dirroot . '/local/ckls/lib.php');

    $data->timemodified = time();

    if (empty($data->ckls_sessionid)) {
        throw new moodle_exception('errornosession', 'ckls');
    }

    local_ckls_require_published_session((int) $data->ckls_sessionid);

    if (!isset($data->displaystyle)) {
        $data->displaystyle = CKLS_DISPLAY_HORIZONTAL;
    }
    if (!isset($data->showoncoursepage)) {
        $data->showoncoursepage = 1;
    }
    if (!isset($data->openinnewtab)) {
        $data->openinnewtab = 0;
    }

    $data->name = mod_ckls_sync_activity_name($data);

    $id = $DB->insert_record('ckls', $data);

    mod_ckls_sync_course_metadata((int) $data->course, (int) $data->ckls_sessionid);

    rebuild_course_cache((int) $data->course);

    return $id;
}

/**
 * Update an existing activity instance.
 *
 * @param \stdClass $data Form data
 * @param \moodleform_mod|null $mform
 * @return bool
 */
function ckls_update_instance(\stdClass $data, $mform = null) {
    global $DB, $USER, $CFG;

    require_once($CFG->dirroot . '/local/ckls/lib.php');

    $data->timemodified = time();
    $data->id = $data->instance;

    if (empty($data->ckls_sessionid)) {
        throw new moodle_exception('errornosession', 'ckls');
    }

    $existing = $DB->get_record('ckls', ['id' => $data->instance], 'ckls_sessionid', MUST_EXIST);
    if ((int) $data->ckls_sessionid !== (int) $existing->ckls_sessionid) {
        local_ckls_require_published_session((int) $data->ckls_sessionid);
    }

    if (!isset($data->showoncoursepage)) {
        $data->showoncoursepage = 1;
    }
    if (!isset($data->openinnewtab)) {
        $data->openinnewtab = 0;
    }

    $data->name = mod_ckls_sync_activity_name($data);

    $DB->update_record('ckls', $data);

    mod_ckls_sync_course_metadata((int) $data->course, (int) $data->ckls_sessionid);

    rebuild_course_cache((int) $data->course);

    if (!empty($data->coursemodule)) {
        \local_ckls\publish\publisher::publish_mod(
            (int) $data->ckls_sessionid,
            (int) $data->course,
            (int) $data->coursemodule,
            (int) $USER->id
        );
    }

    return true;
}

/**
 * Delete an activity instance.
 *
 * @param int $id Instance id
 * @return bool
 */
function ckls_delete_instance(int $id) {
    global $DB;

    if (!$instance = $DB->get_record('ckls', ['id' => $id])) {
        return false;
    }

    $cm = get_coursemodule_from_instance('ckls', $id, $instance->course, false, IGNORE_MISSING);
    if ($cm) {
        \local_ckls\publish\publisher::unpublish_mod((int) $cm->id);
    }

    $DB->delete_records('ckls', ['id' => $id]);
    return true;
}

/**
 * Trigger the viewed event and mark the activity as viewed for completion.
 *
 * @param \stdClass $instance ckls activity instance row
 * @param \stdClass $course Moodle course
 * @param \stdClass|\cm_info $cm Course module
 * @param \context_module $context
 * @return void
 */
function ckls_view(\stdClass $instance, \stdClass $course, $cm, \context_module $context): void {
    global $CFG;

    require_once($CFG->libdir . '/completionlib.php');

    $event = \mod_ckls\event\course_module_viewed::create([
        'objectid' => $instance->id,
        'context' => $context,
    ]);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('course_modules', $cm);
    $event->add_record_snapshot('ckls', $instance);
    $event->trigger();

    $completion = new \completion_info($course);
    $completion->set_module_viewed($cm);
}

/**
 * Course module info cached in the course modinfo.
 *
 * @param \stdClass $coursemodule
 * @return cached_cm_info|null
 */
function ckls_get_coursemodule_info($coursemodule) {
    global $DB;

    if ($coursemodule->modname !== 'ckls') {
        return null;
    }

    $instance = $DB->get_record('ckls', ['id' => $coursemodule->instance], '*', MUST_EXIST);
    $showoncoursepage = (int) ($instance->showoncoursepage ?? 1) === 1;

    $info = new cached_cm_info();
    $info->name = format_string($instance->name);
    $info->customdata = [
        'showoncoursepage' => $showoncoursepage ? 1 : 0,
        'displaystyle' => (int) ($instance->displaystyle ?? CKLS_DISPLAY_DEFAULT),
        'ckls_sessionid' => (int) $instance->ckls_sessionid,
    ];

    if ($coursemodule->showdescription && trim($instance->intro)) {
        $info->content = format_module_intro('ckls', $instance, $coursemodule->id, false);
    }

    return $info;
}

/**
 * Hide the default activity link when the training card is shown inline (label-style).
 *
 * @param cm_info $cm
 * @return void
 */
function ckls_cm_info_dynamic(cm_info $cm) {
    global $DB, $PAGE;

    $instance = $DB->get_record(
        'ckls',
        ['id' => $cm->instance],
        'id, ckls_sessionid, showoncoursepage, displaystyle',
        IGNORE_MISSING
    );
    if (!$instance || !mod_ckls_instance_shows_card_on_coursepage($instance) || !mod_ckls_has_linked_session($instance)) {
        return;
    }

    $PAGE->requires->css('/mod/ckls/styles.css');
    $PAGE->requires->js_call_amd('mod_ckls/coursepage_card', 'init', [(int) $cm->id]);
}

/**
 * Render the unified training card on the course page (not during cache build).
 *
 * @param cm_info $cm
 * @return void
 */
function ckls_cm_info_view(cm_info $cm) {
    global $DB;

    if (!$cm->uservisible) {
        return;
    }

    $instance = $DB->get_record('ckls', ['id' => $cm->instance], '*', MUST_EXIST);
    if (!mod_ckls_instance_shows_card_on_coursepage($instance) || !mod_ckls_has_linked_session($instance)) {
        return;
    }

    $html = mod_ckls_render_activity_card_html($instance, (int) $cm->id);
    if ($html !== '') {
        $cm->set_content($html, true);
        $cm->set_custom_cmlist_item(true);
        $cm->set_extra_classes('local-ckls-coursepage-inline data-ckls-inline');
    }
}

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

namespace mod_ckls\output;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../../lib.php');
require_once($CFG->dirroot . '/local/ckls/lib.php');

use local_ckls\output\renderer as local_renderer;

/**
 * Builds the training card context for CKLS activities.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_card_builder {
    /**
     * Build unified activity card template context.
     *
     * @param \stdClass $instance ckls activity instance
     * @param \stdClass $session local_ckls_session record
     * @param \stdClass $cklscourse local_ckls_course record
     * @param array<string, mixed> $options cmid, showcta, ctaurl, ctalabel, extraclass, forcoursepage
     * @return array<string, mixed>
     */
    public static function build(\stdClass $instance, \stdClass $session, \stdClass $cklscourse, array $options = []): array {
        $variant = ckls_display_style_to_variant((int) ($instance->displaystyle ?? CKLS_DISPLAY_DEFAULT));

        $cardoptions = [
            'variant' => $variant,
            'extraclass' => $options['extraclass'] ?? '',
        ];

        if (!empty($options['showcta'])) {
            $cardoptions['showcta'] = true;
            $cardoptions['ctaurl'] = $options['ctaurl'] ?? '';
            $cardoptions['ctalabel'] = $options['ctalabel'] ?? get_string('access_training', 'local_ckls');
            if (!empty($options['openinnewtab'])) {
                $cardoptions['openinnewtab'] = true;
            } else if (mod_ckls_instance_openinnewtab($instance)) {
                $cardoptions['openinnewtab'] = true;
            }
        }
        if (!empty($options['ctadisabled'])) {
            $cardoptions['ctadisabled'] = true;
            if (!empty($options['ctadisabledtitle'])) {
                $cardoptions['ctadisabledtitle'] = $options['ctadisabledtitle'];
            }
        }

        $context = local_ckls_build_course_card($cklscourse, $cardoptions);
        $context = self::apply_session_languages($context, $session, $variant);
        $context = array_merge($context, self::build_session_context($session, $cklscourse, $variant));
        if (!empty($options['ctadisabled'])) {
            $context['ctadisabled'] = true;
            if (!empty($options['ctadisabledtitle'])) {
                $context['ctadisabledtitle'] = $options['ctadisabledtitle'];
            }
        }
        if (!empty($cardoptions['openinnewtab'])) {
            $context['openinnewtab'] = true;
        }
        $context = local_renderer::prepare_card_context($context);

        if (!empty($options['forcoursepage'])) {
            $context['forcoursepage'] = true;
        }

        return $context;
    }

    /**
     * Replace course language meta with linked session languages.
     *
     * @param array<string, mixed> $context
     * @param \stdClass $session
     * @param string $variant
     * @return array<string, mixed>
     */
    public static function apply_session_languages(array $context, \stdClass $session, string $variant): array {
        $codes = local_ckls_get_session_language_codes((int) $session->id);
        $langcontext = \local_ckls\output\course_card_formatter::format_languages_display($codes, ['variant' => $variant]);

        unset($context['haslanguage'], $context['haslanguagechips'], $context['hasmultiplelanguages']);
        unset($context['language'], $context['languagecode'], $context['languageshort'], $context['languagelabel']);
        unset($context['languagechips'], $context['languagechipsoverflow'], $context['languagechipstooltip']);

        $context = array_merge($context, $langcontext);
        $context['hasmeta'] = !empty($context['hasduration'])
            || !empty($context['haslanguagechips'])
            || !empty($context['haslanguage'])
            || !empty($context['hasreferencecode']);

        return $context;
    }

    /**
     * Template context for the session footer of a card.
     *
     * @param \stdClass $session
     * @param \stdClass $cklscourse
     * @param string $variant
     * @return array<string, mixed>
     */
    public static function build_session_context(\stdClass $session, \stdClass $cklscourse, string $variant): array {
        $status = trim((string) ($session->status ?? ''));
        $dates = self::format_session_dates($session);
        $coursetitle = trim((string) ($cklscourse->title ?? ''));
        $sessiontitle = trim((string) ($session->title ?? ''));
        $showsessiontitle = $sessiontitle !== ''
            && strcasecmp($sessiontitle, $coursetitle) !== 0;

        // Status and dates are hidden on all variants; compact never shows a footer.
        $hassessionfooter = $variant !== 'compact' && $showsessiontitle;

        return [
            'hassessionfooter' => $hassessionfooter,
            'status' => $status,
            'statusclass' => self::status_class($status),
            'statuslabel' => get_string('session_status', 'local_ckls'),
            'dates' => $dates,
            'dateslabel' => get_string('session_dates', 'local_ckls'),
            'showsessiontitle' => $showsessiontitle,
            'sessiontitle' => format_string($sessiontitle),
            'sessionlabel' => get_string('session_label', 'ckls'),
            'variant_compact' => $variant === 'compact',
            'sessioncompactline' => self::build_compact_session_line($status, $dates),
        ];
    }

    /**
     * Format a session's start and end dates.
     *
     * @param \stdClass $session
     * @return string
     */
    public static function format_session_dates(\stdClass $session): string {
        if (empty($session->startat)) {
            return '';
        }
        $datestr = userdate((int) $session->startat);
        if (!empty($session->endat)) {
            $datestr .= ' - ' . userdate((int) $session->endat);
        }
        return $datestr;
    }

    /**
     * CSS class for a session status badge.
     *
     * @param string $status
     * @return string
     */
    public static function status_class(string $status): string {
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', '', $status) ?? '');
        if ($normalized === '') {
            return 'unknown';
        }
        return $normalized;
    }

    /**
     * Text for the session line of a compact card.
     *
     * @param string $status
     * @param string $dates
     * @return string
     */
    private static function build_compact_session_line(string $status, string $dates): string {
        $parts = [];
        if ($status !== '') {
            $parts[] = $status;
        }
        if ($dates !== '') {
            $parts[] = $dates;
        }
        return implode(' · ', $parts);
    }
}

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

namespace local_ckls\output;

/**
 * Renderer for local_ckls.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends \plugin_renderer_base {
    /**
     * Render the global training catalog.
     *
     * @param \stdClass $data
     * @return string
     */
    public function render_catalog(\stdClass $data): string {
        return $this->render_from_template('local_ckls/catalog', (array) $data);
    }

    /**
     * Render the course detail page.
     *
     * @param \stdClass $data
     * @return string
     */
    public function render_course_detail(\stdClass $data): string {
        return $this->render_from_template('local_ckls/course_detail', (array) $data);
    }

    /**
     * Render a single training course card.
     *
     * @param array<string, mixed> $context
     * @return string
     */
    public function render_course_card(array $context): string {
        $context = self::prepare_card_context($context);
        return $this->render_from_template('local_ckls/course_card', $context);
    }

    /**
     * Add derived flags expected by the course_card template.
     *
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public static function prepare_card_context(array $context): array {
        $variant = $context['variant'] ?? 'default';
        $context['variant_' . $variant] = true;
        if (!isset($context['hasmeta'])) {
            $context['hasmeta'] = !empty($context['hasduration'])
                || !empty($context['haslanguagechips'])
                || !empty($context['haslanguage'])
                || !empty($context['hasreferencecode']);
        }
        if (!isset($context['hasduration'])) {
            $context['hasduration'] = !empty($context['duration']);
        }

        if (!empty($context['showcta'])) {
            $label = $context['ctalabel'] ?? '';
            if (!empty($context['ctadisabled'])) {
                $attrs = [
                    'type' => 'button',
                    'class' => 'btn btn-primary btn-sm',
                    'disabled' => 'disabled',
                ];
                if (!empty($context['ctadisabledtitle'])) {
                    $attrs['title'] = $context['ctadisabledtitle'];
                }
                $context['ctahtml'] = \html_writer::tag('button', $label, $attrs);
            } else if (!empty($context['ctaurl'])) {
                $linkattrs = ['class' => 'btn btn-primary btn-sm'];
                if (!empty($context['openinnewtab'])) {
                    $linkattrs['target'] = '_blank';
                    $linkattrs['rel'] = 'noopener noreferrer';
                }
                $context['ctahtml'] = \html_writer::link($context['ctaurl'], $label, $linkattrs);
            } else {
                $context['showcta'] = false;
                $context['ctahtml'] = '';
            }
        } else {
            $context['showcta'] = false;
            $context['ctahtml'] = '';
        }

        return $context;
    }
}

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
require_once($CFG->dirroot . '/mod/ckls/lib.php');
require_once($CFG->dirroot . '/local/ckls/lib.php');

/**
 * Training card preview shown in the activity settings form.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_form_preview implements \renderable, \templatable {
    /** @var \stdClass */
    private $instance;

    /**
     * Constructor.
     *
     * @param \stdClass $instance
     */
    public function __construct(\stdClass $instance) {
        $this->instance = $instance;
    }

    /**
     * Export the preview for the activity_form_preview template.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        if (empty($this->instance->ckls_sessionid)) {
            return ['haspreview' => false];
        }

        [$session, $cklscourse] = mod_ckls_resolve_linked_records($this->instance);

        $published = !empty($session->published_catalog)
            && empty($session->stale)
            && empty($cklscourse->stale)
            && ($cklscourse->status ?? '') === 'PUBLISHED';

        $displaystyle = (int) ($this->instance->displaystyle ?? CKLS_DISPLAY_HORIZONTAL);
        $showoncoursepage = (int) ($this->instance->showoncoursepage ?? 1);

        return [
            'haspreview' => true,
            'published' => $published,
            'unpublishedwarning' => $published ? '' : get_string('linked_training_unpublished', 'ckls'),
            'cardhtml' => mod_ckls_render_form_preview_html(
                (int) $this->instance->ckls_sessionid,
                $displaystyle,
                $showoncoursepage,
                (string) ($this->instance->name ?? '')
            ),
        ];
    }
}

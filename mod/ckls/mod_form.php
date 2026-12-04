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
 * Activity settings form for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Activity settings form for mod_ckls.
 */
class mod_ckls_mod_form extends moodleform_mod {
    /**
     * Define the activity settings form.
     *
     * @return void
     */
    public function definition() {
        global $OUTPUT, $PAGE;

        $mform = $this->_form;

        $mform->addElement('header', 'cklsheader', get_string('ckls_activity_header', 'ckls'));
        $mform->setExpanded('cklsheader', true);

        $currentsessionid = 0;
        $editmode = false;
        $displaystyle = CKLS_DISPLAY_HORIZONTAL;
        if (!empty($this->current->instance)) {
            if (!empty($this->current->instance->ckls_sessionid)) {
                $currentsessionid = (int) $this->current->instance->ckls_sessionid;
                $editmode = true;
            }
            if (isset($this->current->instance->displaystyle)) {
                $displaystyle = (int) $this->current->instance->displaystyle;
            }
        }

        $courseid = !empty($this->current->course) ? (int) $this->current->course : 0;
        $mform->addElement(
            'static',
            'catalogpicker',
            '',
            html_writer::div('', 'local-ckls-picker-panel', [
                'data-region' => 'ckls-catalog-picker',
                'data-session-id' => $currentsessionid,
                'data-display-style' => $displaystyle,
                'data-edit-mode' => $editmode ? '1' : '0',
                'data-course-id' => $courseid,
            ])
        );

        if ($editmode) {
            $preview = new \mod_ckls\output\activity_form_preview($this->current->instance);
            $mform->addElement('static', 'activitypreview', '', $OUTPUT->render($preview));
        } else {
            $mform->addElement(
                'static',
                'activitypreview',
                '',
                html_writer::div('', 'local-ckls-activity-preview', ['data-region' => 'ckls-activity-preview'])
            );
        }

        $mform->addElement('hidden', 'ckls_sessionid', 0);
        $mform->setType('ckls_sessionid', PARAM_INT);
        $mform->getElement('ckls_sessionid')->updateAttributes(['id' => 'id_ckls_sessionid']);

        $mform->addElement('select', 'displaystyle', get_string('displaystyle', 'ckls'), ckls_get_display_styles());
        $mform->setType('displaystyle', PARAM_INT);
        $mform->setDefault('displaystyle', CKLS_DISPLAY_HORIZONTAL);
        $mform->addHelpButton('displaystyle', 'displaystyle', 'ckls');

        $mform->addElement('advcheckbox', 'showoncoursepage', get_string('showoncoursepage', 'ckls'));
        $mform->setType('showoncoursepage', PARAM_INT);
        $mform->setDefault('showoncoursepage', 1);
        $mform->addHelpButton('showoncoursepage', 'showoncoursepage', 'ckls');

        $mform->addElement('advcheckbox', 'openinnewtab', get_string('openinnewtab', 'ckls'));
        $mform->setType('openinnewtab', PARAM_INT);
        $mform->setDefault('openinnewtab', 0);
        $mform->addHelpButton('openinnewtab', 'openinnewtab', 'ckls');

        $PAGE->requires->js_call_amd('mod_ckls/formpicker', 'init', [[
            'sessionId' => $currentsessionid,
            'editMode' => $editmode,
            'displayStyle' => $displaystyle,
            'courseId' => $courseid,
            'displayLink' => CKLS_DISPLAY_LINK,
        ]]);
        $PAGE->requires->css('/local/ckls/styles.css');
        $PAGE->requires->css('/mod/ckls/styles.css');

        $mform->addElement('header', 'descriptionheader', get_string('description_header', 'ckls'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addHelpButton('name', 'namesync', 'ckls');

        $this->standard_intro_elements();

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Validate the selected session.
     *
     * @param mixed $data
     * @param mixed $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = [];

        if (empty($data['ckls_sessionid'])) {
            $errors['catalogpicker'] = get_string('errornosession', 'ckls');
        } else {
            require_once(__DIR__ . '/lib.php');
            try {
                $data['name'] = mod_ckls_sync_activity_name((object) $data);
            } catch (\Throwable $e) {
                $errors['catalogpicker'] = get_string('errornosession', 'ckls');
            }
        }

        if (empty($errors)) {
            $errors = parent::validation($data, $files);
            unset($errors['name']);
        }

        return $errors;
    }

    /**
     * Return submitted data with the activity name set from the training title.
     *
     * @return \stdClass|null
     */
    public function get_data() {
        $data = parent::get_data();
        if ($data) {
            if (!isset($data->showoncoursepage)) {
                $data->showoncoursepage = 1;
            }
            if (!isset($data->openinnewtab)) {
                $data->openinnewtab = 0;
            }
            if (!empty($data->ckls_sessionid)) {
                require_once(__DIR__ . '/lib.php');
                $data->name = mod_ckls_sync_activity_name($data);
            }
        }
        return $data;
    }
}

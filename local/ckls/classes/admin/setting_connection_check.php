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

namespace local_ckls\admin;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * Admin settings row with a button that tests the saved CKLS credentials.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_connection_check extends \admin_setting {
    /** @var string Config flag set when credentials change, so the check runs on the next page load. */
    public const PENDING_FLAG = 'connection_check_pending';

    /**
     * Constructor.
     */
    public function __construct() {
        $this->nosave = true;
        parent::__construct(
            'local_ckls/connectioncheck',
            get_string('settings_connection_check', 'local_ckls'),
            get_string('settings_connection_check_desc', 'local_ckls'),
            ''
        );
    }

    /**
     * This setting stores nothing.
     *
     * @return bool
     */
    public function get_setting() {
        return true;
    }

    /**
     * This setting stores nothing.
     *
     * @return bool
     */
    public function get_defaultsetting() {
        return true;
    }

    /**
     * This setting stores nothing.
     *
     * @param mixed $data
     * @return string Empty string (no error)
     */
    public function write_setting($data) {
        return '';
    }

    /**
     * Render the test button and the result region.
     *
     * @param mixed $data
     * @param string $query
     * @return string
     */
    public function output_html($data, $query = '') {
        global $PAGE;

        $PAGE->requires->js_call_amd('local_ckls/connection_check', 'init', [
            '#local-ckls-connection-check',
            (bool) get_config('local_ckls', self::PENDING_FLAG),
            (new \moodle_url('/local/ckls/admin/content.php'))->out(false),
        ]);

        $html = \html_writer::start_div('', ['id' => 'local-ckls-connection-check']);
        $html .= \html_writer::tag('button', get_string('test_connection', 'local_ckls'), [
            'type' => 'button',
            'class' => 'btn btn-secondary',
            'data-action' => 'test-connection',
        ]);
        $html .= \html_writer::div('', 'd-none', [
            'data-region' => 'connection-status',
            'role' => 'status',
            'aria-live' => 'polite',
        ]);
        $html .= \html_writer::end_div();

        return format_admin_setting($this, $this->visiblename, $html, $this->description, false, '', null, $query);
    }

    /**
     * Callback for credential settings: drop cached tokens and re-check on the next page load.
     *
     * @param string $fullname Name of the changed setting
     * @return void
     */
    public static function credentials_updated(string $fullname): void {
        (new \local_ckls\api\auth())->clear_tokens();
        set_config(self::PENDING_FLAG, 1, 'local_ckls');
    }
}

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
 * Admin settings for local_ckls.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ckls', get_string('pluginname', 'local_ckls'));

    $settings->add(new admin_setting_heading(
        'local_ckls/connection',
        get_string('settings_heading_connection', 'local_ckls'),
        ''
    ));

    $credentialsupdated = 'local_ckls\admin\setting_connection_check::credentials_updated';

    $setting = new admin_setting_configtext(
        'local_ckls/platform',
        get_string('settings_platform', 'local_ckls'),
        get_string('settings_platform_desc', 'local_ckls'),
        '',
        PARAM_HOST
    );
    $setting->set_updatedcallback($credentialsupdated);
    $settings->add($setting);

    $setting = new admin_setting_configtext(
        'local_ckls/api_base',
        get_string('settings_api_base', 'local_ckls'),
        get_string('settings_api_base_desc', 'local_ckls'),
        'https://api.crossknowledge.com',
        PARAM_URL
    );
    $setting->set_updatedcallback($credentialsupdated);
    $settings->add($setting);

    $setting = new admin_setting_configtext(
        'local_ckls/jwt_login',
        get_string('settings_jwt_login', 'local_ckls'),
        get_string('settings_jwt_login_desc', 'local_ckls'),
        '',
        PARAM_RAW_TRIMMED
    );
    $setting->set_updatedcallback($credentialsupdated);
    $settings->add($setting);

    $setting = new admin_setting_configpasswordunmask(
        'local_ckls/jwt_password',
        get_string('settings_jwt_password', 'local_ckls'),
        '',
        ''
    );
    $setting->set_updatedcallback($credentialsupdated);
    $settings->add($setting);

    $settings->add(new admin_setting_configpasswordunmask(
        'local_ckls/sso_api_key',
        get_string('settings_sso_api_key', 'local_ckls'),
        get_string('settings_sso_api_key_desc', 'local_ckls'),
        ''
    ));

    $settings->add(new \local_ckls\admin\setting_connection_check());

    $settings->add(new admin_setting_heading(
        'local_ckls/provisioning',
        get_string('settings_heading_provisioning', 'local_ckls'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_ckls/default_entity_id',
        get_string('settings_default_entity_id', 'local_ckls'),
        get_string('settings_default_entity_id_desc', 'local_ckls'),
        '',
        PARAM_INT
    ));

    $strategies = [
        'email' => get_string('loginstrategy_email', 'local_ckls'),
        'username' => get_string('loginstrategy_username', 'local_ckls'),
        'moodle_id' => get_string('loginstrategy_moodle_id', 'local_ckls'),
    ];
    $settings->add(new admin_setting_configselect(
        'local_ckls/learner_login_strategy',
        get_string('settings_learner_login_strategy', 'local_ckls'),
        get_string('settings_learner_login_strategy_desc', 'local_ckls'),
        'email',
        $strategies
    ));

    $settings->add(new admin_setting_heading(
        'local_ckls/sso',
        get_string('settings_heading_sso', 'local_ckls'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_ckls/sso_use_timestamp',
        get_string('settings_sso_use_timestamp', 'local_ckls'),
        get_string('settings_sso_use_timestamp_desc', 'local_ckls'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_ckls/sso_link_ttl_minutes',
        get_string('settings_sso_link_ttl_minutes', 'local_ckls'),
        get_string('settings_sso_link_ttl_minutes_desc', 'local_ckls'),
        '5',
        PARAM_INT
    ));

    $ADMIN->add('localplugins', $settings);

    $ADMIN->add('localplugins', new admin_externalpage(
        'local_ckls_content',
        get_string('settings_content_page', 'local_ckls'),
        new moodle_url('/local/ckls/admin/content.php'),
        'local/ckls:manage'
    ));
}

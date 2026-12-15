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
 * English strings for local_ckls.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'CKLS Integration';
$string['ckls:viewcatalog'] = 'View CKLS training catalog';
$string['ckls:launch'] = 'Launch CKLS training sessions';
$string['ckls:manage'] = 'Manage CKLS integration settings and content';
$string['ckls:import'] = 'Import CKLS training courses and sessions';
$string['ckls:publishcatalog'] = 'Publish CKLS sessions to the global catalog';
$string['cachedef_idmap'] = 'CKLS identifier mapping';

$string['settings_heading_connection'] = 'CKLS connection';
$string['settings_platform'] = 'Platform hostname';
$string['settings_platform_desc'] = 'CKLS instance hostname only, e.g. myinstance.crossknowledge.com';
$string['settings_api_base'] = 'API base URL';
$string['settings_api_base_desc'] = 'Default: https://api.crossknowledge.com';
$string['settings_jwt_login'] = 'API admin login';
$string['settings_jwt_login_desc'] = 'Administrator account with API access (super user required for v1 endpoints)';
$string['settings_jwt_password'] = 'API admin password';
$string['settings_sso_api_key'] = 'SSO API key';
$string['settings_sso_api_key_desc'] = 'Platform SSO API key from CKLS instance configuration';
$string['settings_connection_check'] = 'Connection check';
$string['settings_connection_check_desc'] = 'Signs in to CKLS with the saved platform, API URL, login and password, then fetches one training session. The check runs automatically after you save new credentials.';

$string['settings_heading_provisioning'] = 'Learner provisioning';
$string['settings_default_entity_id'] = 'Default entity ID';
$string['settings_default_entity_id_desc'] = 'CKLS entity ID used when creating learners via API';
$string['settings_learner_login_strategy'] = 'CKLS login mapping';
$string['settings_learner_login_strategy_desc'] = 'How Moodle users are mapped to CKLS learner logins';
$string['loginstrategy_email'] = 'Use email as login';
$string['loginstrategy_username'] = 'Use Moodle username';
$string['loginstrategy_moodle_id'] = 'Use moodle_{id} prefix';

$string['settings_heading_sso'] = 'SSO launch';
$string['settings_sso_use_timestamp'] = 'Use timestamp on SSO links';
$string['settings_sso_use_timestamp_desc'] = 'Adds expiry to SSO SmartLinks (recommended)';
$string['settings_sso_link_ttl_minutes'] = 'SSO link validity (minutes)';
$string['settings_sso_link_ttl_minutes_desc'] = 'How long generated SSO links remain valid';

$string['settings_content_page'] = 'Capabl Catalogue';

$string['admin_content'] = 'Capabl Catalogue';
$string['capab_catalogue_help'] = 'Every training course and session from CKLS. Sessions stay hidden until you publish them.';
$string['capab_syncing_title'] = 'Sync in progress';
$string['capab_syncing_progress'] = '{$a->done} / {$a->total}';
$string['capab_phase_starting'] = 'Starting…';
$string['capab_phase_courses'] = 'Step 1 of 3: importing training courses';
$string['capab_phase_sessions'] = 'Step 2 of 3: importing sessions';
$string['capab_phase_languages'] = 'Step 3 of 3: fetching session languages (the catalogue is already usable)';
$string['capab_sync_queued_title'] = 'Sync queued';
$string['capab_sync_queued_help'] = 'It starts at the next Moodle cron run, usually within a minute.';
$string['capab_sync_cron_hint'] = 'Still waiting? Make sure Moodle cron is running.';
$string['capab_show_more'] = 'Show more ({$a} remaining)';
$string['capab_library_summary'] = '{$a->courses} courses · {$a->sessions} sessions · {$a->published} published';
$string['capab_connection_ok'] = 'Connection OK';
$string['capab_connection_failed'] = 'Connection failed';
$string['capab_filter_library'] = 'Filter by title or reference code…';
$string['capab_session_count_one'] = '1 session';
$string['capab_session_count_many'] = '{$a} sessions';
$string['capab_filter_published'] = 'Published';
$string['capab_filter_unpublished'] = 'Unpublished';
$string['capab_synced_empty_title'] = 'Your catalogue is empty';
$string['capab_synced_empty_help'] = 'Synchronise with CKLS to import all training courses and their sessions.';
$string['capab_clear_library'] = 'Clear library';
$string['capab_clear_library_help'] = 'Remove all synced CKLS courses and sessions from Moodle.';
$string['capab_clear_confirm'] = 'Type DELETE to confirm clearing the entire library.';
$string['capab_remove_course'] = 'Remove course';
$string['capab_remove_course_confirm'] = 'Remove "{$a}" and all its sessions from Moodle?';
$string['capab_refresh_library'] = 'Refresh library';
$string['capab_footer_last_sync'] = 'Last sync';
$string['capab_footer_never'] = 'Never';
$string['capab_sync_confirm'] = 'Synchronise all training courses and sessions from CKLS? The sync runs in the background.';
$string['capab_hidden_toast'] = 'Hidden from catalog.';
$string['capab_published_toast'] = 'Published to catalog.';
$string['capab_refresh'] = 'Refresh';
$string['capab_refresh_complete'] = 'Course refreshed.';
$string['capab_sync_details'] = '{$a->time} — {$a->courses} courses, {$a->sessions} sessions, {$a->duration}s';
$string['capab_publish_selected'] = 'Publish selected';
$string['capab_hide_selected'] = 'Hide selected';
$string['capab_library_empty_filter'] = 'No courses match your filter.';
$string['capab_remove_complete'] = 'Course removed from library.';
$string['capab_clear_complete'] = 'Library cleared ({$a->courses} courses, {$a->sessions} sessions).';
$string['capab_select_session'] = 'Select at least one session.';
$string['capab_sync_queued_toast'] = 'Sync queued. Progress appears here as soon as it starts.';
$string['error_removeblocked'] = 'Cannot remove: content is used in Moodle activities: {$a}';
$string['capab_clear_complete_partial'] = 'Removed {$a->courses} courses and {$a->sessions} sessions. Some items could not be removed because they are still used in Moodle activities.';
$string['capab_clear_blocked'] = 'Nothing was removed. The following Moodle activities are still using synced sessions:';
$string['capab_clear_blockers_title'] = 'Still in use in Moodle courses';
$string['search'] = 'Search';
$string['imported_courses'] = 'Imported courses';
$string['loading'] = 'Loading...';
$string['status_published'] = 'Published';
$string['status_construction'] = 'In construction';
$string['status_archived'] = 'Archived';

$string['catalogtitle'] = 'Training catalog';
$string['catalogempty'] = 'No training courses are currently available.';
$string['course_detail'] = 'Course details';
$string['sessions'] = 'Sessions';
$string['session_status'] = 'Status';
$string['session_dates'] = 'Dates';
$string['access_training'] = 'Access training';
$string['view_course'] = 'View course';
$string['back_to_catalog'] = 'Back to catalog';
$string['no_sessions'] = 'No sessions are available for this course.';
$string['duration'] = 'Duration';
$string['type'] = 'Type';
$string['language'] = 'Language';

$string['type_blended'] = 'Blended';
$string['type_blendedx'] = 'Blended learning';
$string['type_elearning'] = 'E-learning';
$string['type_learning_channel'] = 'Learning channel';
$string['type_knowledge_community'] = 'Knowledge community';
$string['type_learning_feed'] = 'Learning feed';
$string['type_campus'] = 'Campus';
$string['type_guided'] = 'Guided';
$string['type_program'] = 'Program';

$string['visible'] = 'Visible in catalog';
$string['hidden'] = 'Hidden';
$string['show'] = 'Show';
$string['hide'] = 'Hide';
$string['filter_all'] = 'All';
$string['filter_visible'] = 'Visible only';
$string['filter_hidden'] = 'Hidden only';
$string['syncedat'] = 'Last synced';
$string['ckls_status'] = 'CKLS status';
$string['course'] = 'Course';
$string['actions'] = 'Actions';

$string['test_connection'] = 'Test connection';
$string['sync_now'] = 'Sync all';
$string['sync_queued'] = 'Full sync has been queued. It runs in the background at the next cron run, usually within a minute.';
$string['connection_ok'] = 'Connection successful. Retrieved {$a} training session(s).';
$string['connection_failed'] = 'Connection failed: {$a}';
$string['connection_testing'] = 'Testing the connection to CKLS…';
$string['connection_unsaved'] = 'You have unsaved changes. Save them before testing the connection.';
$string['connection_open_catalogue'] = 'Open the Capabl Catalogue';
$string['connection_sync_running'] = 'A synchronisation is already running.';
$string['connection_sync_prompt_title'] = 'Synchronise all courses?';
$string['connection_sync_prompt_body'] = 'The connection to CKLS works. Do you want to synchronise the whole catalogue now? All training courses and their sessions are imported in the background. New sessions stay hidden until you publish them.';
$string['connection_sync_prompt_confirm'] = 'Synchronise all courses';
$string['sync_success'] = 'Sync completed: {$a->courses} course(s), {$a->sessions} session(s).';
$string['sync_failed'] = 'Sync failed: {$a}';
$string['last_sync'] = 'Last sync';

$string['launch_failed'] = 'Unable to launch training. Please contact your administrator.';
$string['launch_account_exists'] = 'An account conflict occurred. Please contact support.';
$string['session_not_available'] = 'This training session is not available.';
$string['privacy:launchlogs'] = 'Launch logs';
$string['privacy:metadata:ckls'] = 'To launch training, learner details are sent to CrossKnowledge Learning Suite (CKLS) to find or create the learner account, register it for the session and build the single sign-on link.';
$string['privacy:metadata:ckls:email'] = 'The learner\'s email address';
$string['privacy:metadata:ckls:firstname'] = 'The learner\'s first name';
$string['privacy:metadata:ckls:lang'] = 'The learner\'s preferred language';
$string['privacy:metadata:ckls:lastname'] = 'The learner\'s last name';
$string['privacy:metadata:ckls:login'] = 'The learner\'s CKLS login (email, username or Moodle user ID, depending on settings)';
$string['privacy:metadata:local_ckls_launch_log:source'] = 'Where the launch started (catalog or activity)';
$string['privacy:metadata:local_ckls_session_publish'] = 'Records of where CKLS sessions are published';
$string['privacy:metadata:local_ckls_session_publish:publishedby'] = 'The Moodle user who published the session';
$string['privacy:metadata:local_ckls_session_publish:sessionid'] = 'The CKLS session that was published';
$string['privacy:metadata:local_ckls_session_publish:timecreated'] = 'When the session was published';
$string['privacy:publishrecords'] = 'Publish records';
$string['privacy:metadata:local_ckls_launch_log'] = 'Records of CKLS training launch attempts';
$string['privacy:metadata:local_ckls_launch_log:userid'] = 'The Moodle user who launched training';
$string['privacy:metadata:local_ckls_launch_log:sessionid'] = 'The CKLS session that was launched';
$string['privacy:metadata:local_ckls_launch_log:ckls_learner_uuid'] = 'The CKLS learner UUID';
$string['privacy:metadata:local_ckls_launch_log:action'] = 'The action performed (found, created, registered, redirected)';
$string['privacy:metadata:local_ckls_launch_log:success'] = 'Whether the launch succeeded';
$string['privacy:metadata:local_ckls_launch_log:errormessage'] = 'Error message if launch failed';
$string['privacy:metadata:local_ckls_launch_log:timecreated'] = 'When the launch was attempted';

$string['task_sync_courses'] = 'Sync the CKLS catalogue (training courses and sessions)';

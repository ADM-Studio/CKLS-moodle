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

namespace local_ckls\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for local_ckls.
 *
 * Launch logs and publish records are stored in the system context.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the personal data stored locally and sent to CKLS.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_ckls_launch_log', [
            'userid' => 'privacy:metadata:local_ckls_launch_log:userid',
            'sessionid' => 'privacy:metadata:local_ckls_launch_log:sessionid',
            'ckls_learner_uuid' => 'privacy:metadata:local_ckls_launch_log:ckls_learner_uuid',
            'action' => 'privacy:metadata:local_ckls_launch_log:action',
            'source' => 'privacy:metadata:local_ckls_launch_log:source',
            'success' => 'privacy:metadata:local_ckls_launch_log:success',
            'errormessage' => 'privacy:metadata:local_ckls_launch_log:errormessage',
            'timecreated' => 'privacy:metadata:local_ckls_launch_log:timecreated',
        ], 'privacy:metadata:local_ckls_launch_log');

        $collection->add_database_table('local_ckls_session_publish', [
            'sessionid' => 'privacy:metadata:local_ckls_session_publish:sessionid',
            'publishedby' => 'privacy:metadata:local_ckls_session_publish:publishedby',
            'timecreated' => 'privacy:metadata:local_ckls_session_publish:timecreated',
        ], 'privacy:metadata:local_ckls_session_publish');

        $collection->add_external_location_link('ckls', [
            'login' => 'privacy:metadata:ckls:login',
            'email' => 'privacy:metadata:ckls:email',
            'firstname' => 'privacy:metadata:ckls:firstname',
            'lastname' => 'privacy:metadata:ckls:lastname',
            'lang' => 'privacy:metadata:ckls:lang',
        ], 'privacy:metadata:ckls');

        return $collection;
    }

    /**
     * Get the contexts containing data for a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        $hasdata = $DB->record_exists('local_ckls_launch_log', ['userid' => $userid])
            || $DB->record_exists('local_ckls_session_publish', ['publishedby' => $userid]);
        if ($hasdata) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Get the users with data in a context.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_ckls_launch_log}', []);
        $userlist->add_from_sql(
            'publishedby',
            'SELECT publishedby FROM {local_ckls_session_publish} WHERE publishedby IS NOT NULL',
            []
        );
    }

    /**
     * Export launch logs and publish records for a user.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        if (!self::includes_system_context($contextlist)) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        $context = \context_system::instance();
        $subcontext = [get_string('pluginname', 'local_ckls')];

        $logs = $DB->get_records('local_ckls_launch_log', ['userid' => $userid], 'timecreated DESC');
        if ($logs) {
            $data = [];
            foreach ($logs as $log) {
                $data[] = (object) [
                    'sessionid' => $log->sessionid,
                    'ckls_learner_uuid' => $log->ckls_learner_uuid,
                    'action' => $log->action,
                    'source' => $log->source,
                    'success' => transform::yesno($log->success),
                    'errormessage' => $log->errormessage,
                    'time' => transform::datetime($log->timecreated),
                ];
            }
            writer::with_context($context)->export_data(
                array_merge($subcontext, [get_string('privacy:launchlogs', 'local_ckls')]),
                (object) ['launch_logs' => $data]
            );
        }

        $publishes = $DB->get_records('local_ckls_session_publish', ['publishedby' => $userid], 'timecreated DESC');
        if ($publishes) {
            $data = [];
            foreach ($publishes as $publish) {
                $data[] = (object) [
                    'sessionid' => $publish->sessionid,
                    'target' => $publish->target,
                    'time' => transform::datetime($publish->timecreated),
                ];
            }
            writer::with_context($context)->export_data(
                array_merge($subcontext, [get_string('privacy:publishrecords', 'local_ckls')]),
                (object) ['publish_records' => $data]
            );
        }
    }

    /**
     * Delete all personal data in a context.
     *
     * @param \context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $DB->delete_records('local_ckls_launch_log');
        $DB->set_field_select('local_ckls_session_publish', 'publishedby', null, 'publishedby IS NOT NULL');
    }

    /**
     * Delete personal data for one user.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        if (!self::includes_system_context($contextlist)) {
            return;
        }
        $userid = $contextlist->get_user()->id;
        $DB->delete_records('local_ckls_launch_log', ['userid' => $userid]);
        $DB->set_field('local_ckls_session_publish', 'publishedby', null, ['publishedby' => $userid]);
    }

    /**
     * Delete personal data for several users in a context.
     *
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM || empty($userlist->get_userids())) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_ckls_launch_log', "userid {$insql}", $params);
        $DB->set_field_select('local_ckls_session_publish', 'publishedby', null, "publishedby {$insql}", $params);
    }

    /**
     * Whether an approved context list contains the system context.
     *
     * @param approved_contextlist $contextlist
     * @return bool
     */
    private static function includes_system_context(approved_contextlist $contextlist): bool {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                return true;
            }
        }
        return false;
    }
}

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
 * Web service function definitions for local_ckls.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ckls_publish_sessions' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'publish_sessions',
        'description' => 'Publish or hide sessions in global catalog',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ckls:publishcatalog',
    ],
    'local_ckls_refresh_training' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'refresh_training',
        'description' => 'Refresh an imported training course from CKLS',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ckls:manage',
    ],
    'local_ckls_list_imported' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'list_imported',
        'description' => 'List imported CKLS courses and sessions',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ckls:manage',
    ],
    'local_ckls_trigger_sync' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'trigger_sync',
        'description' => 'Queue full CKLS library sync',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ckls:manage',
    ],
    'local_ckls_test_connection' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'test_connection',
        'description' => 'Test CKLS API connection',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ckls:manage',
    ],
    'local_ckls_get_sync_status' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'get_sync_status',
        'description' => 'Get last CKLS sync status',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ckls:manage',
    ],
    'local_ckls_remove_course' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'remove_course',
        'description' => 'Remove an imported course from the Capab library',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ckls:manage',
    ],
    'local_ckls_clear_library' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'clear_library',
        'description' => 'Clear all imported CKLS library content',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ckls:manage',
    ],
    'local_ckls_list_published_catalog' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'list_published_catalog',
        'description' => 'List catalog-published CKLS courses and sessions for activity picker',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'mod/ckls:addinstance',
    ],
    'local_ckls_get_linked_session' => [
        'classname' => 'local_ckls\external\api',
        'methodname' => 'get_linked_session',
        'description' => 'Get linked CKLS course and session for activity edit form',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'mod/ckls:addinstance',
    ],
];

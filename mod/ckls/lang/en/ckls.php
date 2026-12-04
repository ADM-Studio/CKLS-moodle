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
 * English strings for mod_ckls.
 *
 * @package    mod_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['modulename'] = 'Capabl Training Course';
$string['modulenameplural'] = 'Capabl Training Courses';
$string['pluginname'] = 'Capabl Training Course';
$string['pluginadministration'] = 'Capabl Training Course administration';
$string['privacy:metadata'] = 'The Capabl Training Course activity stores no personal data. Launch records and the data sent to CKLS are handled by the CKLS Integration plugin (local_ckls).';

$string['ckls:addinstance'] = 'Add a Capabl Training Course activity';
$string['ckls:view'] = 'View and launch Capabl Training Course';

$string['ckls_session'] = 'Training session';
$string['ckls_activity_header'] = 'Capabl Training Course';
$string['description_header'] = 'Description';
$string['linked_training_summary'] = 'Linked training';
$string['activity_preview'] = 'Preview';
$string['change_training'] = 'Change training';
$string['preview_cta_disabled_help'] = 'Access training is available on the course page after saving.';
$string['linked_training_unpublished'] = 'This linked session is no longer published in the catalog. You can keep the existing link, but you must publish it again to select a different session.';
$string['ckls_form_help'] = 'Browse available courses or search the published CKLS catalog, then expand a training and choose a session. Only sessions published in the content manager are available.';
$string['picker_tab_available'] = 'Available courses';
$string['picker_tab_available_count'] = 'Available courses ({$a})';
$string['picker_tab_search'] = 'Search';
$string['picker_filter_available'] = 'Filter by title or code…';
$string['picker_search_hint'] = 'Type to search the published catalog.';
$string['picker_choose_session'] = 'Choose a session';
$string['picker_session_count_one'] = '1 session';
$string['picker_session_count_many'] = '{$a} sessions';
$string['picker_loading'] = 'Loading…';
$string['catalogsearch'] = 'Search published catalog';
$string['catalogcourse'] = 'Training course';
$string['catalogsession'] = 'Session';
$string['catalogempty'] = 'No published training courses match your search.';
$string['catalogsessionunavailable'] = 'The linked session is no longer published in the catalog. You can keep the existing link, but you must publish it again to select a different session.';
$string['errornosession'] = 'No CKLS session selected.';
$string['error_sessionmissing'] = 'This activity is not linked to an available CKLS session. Ask a teacher to edit the activity and choose a session.';
$string['restore_sessionnotfound'] = 'The CKLS session linked to "{$a}" is not in this site\'s CKLS library. The activity was restored without a session; edit it to choose one.';
$string['error_sessionnotpublished'] = 'The selected session is not published in the CKLS catalog.';
$string['noactivities'] = 'No Capabl Training Course activities in this course.';
$string['displaystyle'] = 'Display style';
$string['displaystyle_help'] = 'Choose how the linked training course is displayed on the course page: training card (vertical, horizontal, or compact row) or the default Moodle activity link only.';
$string['displaystyle_default'] = 'Card (vertical)';
$string['displaystyle_horizontal'] = 'Card (horizontal)';
$string['displaystyle_compact'] = 'Compact row';
$string['displaystyle_link'] = 'Link only';
$string['session_info'] = 'Session details';
$string['session_label'] = 'Session';
$string['showoncoursepage'] = 'Show training card on course page';
$string['showoncoursepage_help'] = 'When enabled, the unified training card replaces the default activity link on the course page. Use the Access training button on the card to launch the session.';
$string['openinnewtab'] = 'Open training in a new tab';
$string['openinnewtab_help'] = 'When enabled, the Access training button opens CKLS in a new browser tab and keeps this Moodle page open. When disabled, training opens in the same tab.';
$string['openinnewtab_landing'] = 'Training opens in a new browser tab. Click Access training to start.';
$string['namesync'] = 'Activity name';
$string['namesync_help'] = 'The activity name is set automatically from the linked CKLS training course title.';
$string['name_placeholder'] = 'Select a session to set the activity name';

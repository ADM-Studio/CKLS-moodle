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
 * CKLS connection check on the plugin settings page, with a prompt to sync all courses.
 *
 * @module     local_ckls/connection_check
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import ModalEvents from 'core/modal_events';
import ModalSaveCancel from 'core/modal_save_cancel';
import Notification from 'core/notification';
import {getString, getStrings} from 'core/str';

const CREDENTIAL_FIELDS = ['platform', 'api_base', 'jwt_login', 'jwt_password'];

/**
 * Test the saved CKLS credentials.
 *
 * @returns {Promise<{success: boolean, sessioncount: number, message: string, syncactive: boolean}>}
 */
export const testConnection = () => Ajax.call([{methodname: 'local_ckls_test_connection', args: {}}])[0];

/**
 * Queue a full sync of all CKLS training courses.
 *
 * @returns {Promise}
 */
export const queueFullSync = () => Ajax.call([{methodname: 'local_ckls_trigger_sync', args: {}}])[0];

/**
 * Ask the user whether to synchronise all courses now.
 *
 * @returns {Promise<boolean>} True when the user confirmed.
 */
export const promptSync = async() => {
    const [title, body, confirm] = await getStrings([
        {key: 'connection_sync_prompt_title', component: 'local_ckls'},
        {key: 'connection_sync_prompt_body', component: 'local_ckls'},
        {key: 'connection_sync_prompt_confirm', component: 'local_ckls'},
    ]);
    const modal = await ModalSaveCancel.create({
        title,
        body,
        buttons: {save: confirm},
        removeOnClose: true,
    });

    return new Promise((resolve) => {
        let confirmed = false;
        modal.getRoot().on(ModalEvents.save, () => {
            confirmed = true;
        });
        modal.getRoot().on(ModalEvents.hidden, () => resolve(confirmed));
        modal.show();
    });
};

/**
 * Show a message in the status region, optionally followed by a link.
 *
 * @param {HTMLElement} status
 * @param {string} type Bootstrap alert type
 * @param {string} text
 * @param {{url: string, label: string}|null} link
 */
const showStatus = (status, type, text, link = null) => {
    status.className = `alert alert-${type} mt-2 mb-0`;
    status.textContent = text;
    if (link) {
        const anchor = document.createElement('a');
        anchor.href = link.url;
        anchor.textContent = link.label;
        status.append(' ', anchor);
    }
};

/**
 * Initialise the connection check on the settings page.
 *
 * @param {string} selector Container of the check button and status region
 * @param {boolean} autorun Run the check immediately (credentials were just saved)
 * @param {string} catalogueUrl Capabl Catalogue page, where sync progress is shown
 */
export const init = (selector, autorun, catalogueUrl) => {
    const root = document.querySelector(selector);
    if (!root) {
        return;
    }
    const button = root.querySelector('[data-action="test-connection"]');
    const status = root.querySelector('[data-region="connection-status"]');

    let unsaved = false;
    CREDENTIAL_FIELDS.forEach((name) => {
        document.getElementById(`id_s_local_ckls_${name}`)?.addEventListener('input', () => {
            unsaved = true;
        });
    });

    const run = async() => {
        if (unsaved) {
            showStatus(status, 'warning', await getString('connection_unsaved', 'local_ckls'));
            return;
        }

        button.disabled = true;
        try {
            showStatus(status, 'info', await getString('connection_testing', 'local_ckls'));
            const result = await testConnection();
            if (!result.success) {
                showStatus(status, 'danger', await getString('connection_failed', 'local_ckls', result.message));
                return;
            }

            const catalogueLink = {url: catalogueUrl, label: await getString('connection_open_catalogue', 'local_ckls')};
            const ok = await getString('connection_ok', 'local_ckls', result.sessioncount);
            if (result.syncactive) {
                const running = await getString('connection_sync_running', 'local_ckls');
                showStatus(status, 'success', `${ok} ${running}`, catalogueLink);
                return;
            }
            showStatus(status, 'success', ok);

            if (await promptSync()) {
                await queueFullSync();
                showStatus(status, 'success', await getString('sync_queued', 'local_ckls'), catalogueLink);
            }
        } catch (error) {
            Notification.exception(error);
        } finally {
            button.disabled = false;
        }
    };

    button.addEventListener('click', run);
    if (autorun) {
        run();
    }
};

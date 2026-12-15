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
 * Capabl Catalogue admin page: sync the CKLS catalogue, publish sessions, remove content.
 *
 * @module     local_ckls/capab_catalogue
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([
    'core/ajax',
    'core/notification',
    'core/str',
    'local_ckls/catalogue_cards',
    'local_ckls/connection_check',
], function(Ajax, Notification, Str, Cards, ConnectionCheck) {
    const SELECTORS = {
        library: '[data-region="capab-library"]',
        libraryList: '[data-region="capab-library-list"]',
        librarySummary: '[data-region="capab-library-summary"]',
        libraryFilter: '[data-region="capab-library-filter"]',
        libraryPublishFilter: '[data-region="capab-library-publish-filter"]',
        connectionStatus: '[data-region="capab-connection-status"]',
        lastSync: '[data-region="capab-last-sync"]',
        syncDetails: '[data-region="capab-sync-details-body"]',
        syncTrigger: '[data-action="trigger-sync"]',
        syncProgress: '[data-region="capab-sync-progress"]',
        clearBlockers: '[data-region="capab-clear-blockers"]',
    };

    const SYNC_POLL_INTERVAL_MS = 3000;
    const CRON_HINT_AFTER_SEC = 120;
    const PAGE_SIZE = 25;
    const PHASES = ['courses', 'sessions', 'languages'];

    const STRING_KEYS = {
        syncingProgress: 'capab_syncing_progress',
        phaseCourses: 'capab_phase_courses',
        phaseSessions: 'capab_phase_sessions',
        phaseLanguages: 'capab_phase_languages',
        phaseStarting: 'capab_phase_starting',
        librarySummary: 'capab_library_summary',
        sessionCountOne: 'capab_session_count_one',
        sessionCountMany: 'capab_session_count_many',
        removeCourseConfirm: 'capab_remove_course_confirm',
        removeComplete: 'capab_remove_complete',
        selectSession: 'capab_select_session',
        publishedToast: 'capab_published_toast',
        hiddenToast: 'capab_hidden_toast',
        refreshComplete: 'capab_refresh_complete',
        syncQueuedToast: 'capab_sync_queued_toast',
        syncConfirm: 'capab_sync_confirm',
        syncSuccess: 'sync_success',
        syncFailed: 'sync_failed',
        syncDetails: 'capab_sync_details',
        clearLibrary: 'capab_clear_library',
        clearConfirm: 'capab_clear_confirm',
        clearComplete: 'capab_clear_complete',
        clearCompletePartial: 'capab_clear_complete_partial',
        clearBlocked: 'capab_clear_blocked',
        connectionOk: 'connection_ok',
        connectionFailed: 'connection_failed',
        connectionOkShort: 'capab_connection_ok',
        connectionFailedShort: 'capab_connection_failed',
        lastSync: 'capab_footer_last_sync',
        never: 'capab_footer_never',
    };

    const strings = {};

    const call = (methodname, args = {}) => Ajax.call([{methodname, args}])[0];

    const HTML_ENTITIES = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'};

    const escapeHtml = (text) => (text === null || text === undefined ? '' : String(text))
        .replace(/[&<>"']/g, (char) => HTML_ENTITIES[char]);

    const fill = (template, values) => Object.keys(values).reduce(
        (text, key) => text.split(`{$a->${key}}`).join(String(values[key])),
        template || ''
    );

    const loadStrings = () => {
        const names = Object.keys(STRING_KEYS);
        return Str.get_strings(names.map((name) => ({key: STRING_KEYS[name], component: 'local_ckls'})))
            .then((values) => {
                names.forEach((name, i) => {
                    strings[name] = values[i];
                });
                return strings;
            });
    };

    // Sync status.

    const syncBannerContext = (sync) => {
        if (sync.queued) {
            const waited = Math.floor(Date.now() / 1000) - (sync.queuedAt || 0);
            return {queued: true, cronhint: waited > CRON_HINT_AFTER_SEC};
        }

        const step = PHASES.indexOf(sync.phase);
        const labels = [strings.phaseCourses, strings.phaseSessions, strings.phaseLanguages];
        const total = sync.total || 0;
        const done = Math.min(sync.done || 0, total);
        const phasepct = total > 0 ? done / total : 0;
        return {
            queued: false,
            cronhint: false,
            phaselabel: step >= 0 ? labels[step] : strings.phaseStarting,
            counter: total > 0 ? fill(strings.syncingProgress, {done, total}) : '',
            overall: step >= 0 ? Math.round(((step + phasepct) / PHASES.length) * 100) : 0,
        };
    };

    const isSyncActive = (root) => root._sync.inProgress || root._sync.queued;

    const updateSyncUI = (root) => {
        const banner = root.querySelector(SELECTORS.syncProgress);
        const active = isSyncActive(root);
        if (banner) {
            banner.classList.toggle('d-none', !active);
            if (active) {
                Cards.renderInto(banner, 'local_ckls/catalogue_sync_banner', syncBannerContext(root._sync))
                    .catch(Notification.exception);
            } else {
                Cards.clear(banner);
            }
        }
        root.querySelectorAll(SELECTORS.syncTrigger).forEach((btn) => {
            btn.disabled = active;
        });
    };

    const updateLastSync = (root, status) => {
        const el = root.querySelector(SELECTORS.lastSync);
        if (el) {
            el.textContent = `${strings.lastSync}: ${status.last_sync_at || strings.never}`;
        }
        const details = root.querySelector(SELECTORS.syncDetails);
        if (details && status.last_log) {
            const log = status.last_log;
            details.textContent = fill(strings.syncDetails, {
                time: log.timecreated,
                courses: log.courses_synced,
                sessions: log.sessions_synced,
                duration: log.duration,
            }) + (log.errormessage ? ` — ${log.errormessage}` : '');
        }
    };

    const applyStatus = (root, status) => {
        const wasActive = isSyncActive(root);
        const previousPhase = root._sync.phase;
        root._sync.inProgress = !!status.in_progress;
        root._sync.queued = !!status.queued;
        root._sync.phase = status.phase || '';
        root._sync.total = parseInt(status.courses_total, 10) || 0;
        root._sync.done = parseInt(status.courses_done, 10) || 0;
        if (root._sync.queued && !root._sync.queuedAt) {
            root._sync.queuedAt = Math.floor(Date.now() / 1000);
        }
        updateSyncUI(root);

        // Courses are in the library once the courses step is over: show them while sessions import.
        if (root._sync.inProgress && previousPhase && previousPhase !== root._sync.phase) {
            loadLibrary(root);
        }

        if (wasActive && !isSyncActive(root)) {
            stopPolling(root);
            root._sync.queuedAt = 0;
            updateLastSync(root, status);
            loadLibrary(root);
            const log = status.last_log;
            if (log && log.success) {
                Notification.addNotification({
                    message: fill(strings.syncSuccess, {courses: log.courses_synced, sessions: log.sessions_synced}),
                    type: 'success',
                });
            } else if (log) {
                Notification.addNotification({
                    message: escapeHtml(strings.syncFailed.replace('{$a}', log.errormessage || '')),
                    type: 'error',
                });
            }
        }
    };

    const stopPolling = (root) => {
        if (root._pollTimer) {
            clearInterval(root._pollTimer);
            root._pollTimer = null;
        }
    };

    const pollStatus = (root) => call('local_ckls_get_sync_status')
        .then((status) => applyStatus(root, status))
        .catch(() => null);

    const startPolling = (root) => {
        stopPolling(root);
        root._pollTimer = setInterval(() => pollStatus(root), SYNC_POLL_INTERVAL_MS);
    };

    const triggerFullSync = (root, confirmed = false) => {
        if (!confirmed && !window.confirm(strings.syncConfirm)) {
            return Promise.resolve();
        }
        return call('local_ckls_trigger_sync').then(() => {
            Notification.addNotification({message: strings.syncQueuedToast, type: 'info'});
            root._sync.queued = true;
            root._sync.queuedAt = Math.floor(Date.now() / 1000);
            updateSyncUI(root);
            startPolling(root);
            return pollStatus(root);
        }).catch(Notification.exception);
    };

    const testConnection = (root, button) => {
        button.disabled = true;
        const statusEl = root.querySelector(SELECTORS.connectionStatus);
        return ConnectionCheck.testConnection().then((response) => {
            if (statusEl) {
                statusEl.textContent = response.success ? strings.connectionOkShort : strings.connectionFailedShort;
                statusEl.className = response.success ? 'text-success' : 'text-danger';
            }
            if (!response.success) {
                Notification.addNotification({
                    message: escapeHtml(strings.connectionFailed.replace('{$a}', response.message)),
                    type: 'error',
                });
                return null;
            }
            Notification.addNotification({
                message: strings.connectionOk.replace('{$a}', String(response.sessioncount)),
                type: 'success',
            });
            if (response.syncactive || isSyncActive(root)) {
                return null;
            }
            return ConnectionCheck.promptSync().then((confirmed) => (confirmed ? triggerFullSync(root, true) : null));
        }).catch(Notification.exception).then(() => {
            button.disabled = false;
            return null;
        });
    };

    // Library.

    const languageChipsContext = (session, maxVisible = 5) => {
        const seen = new Set();
        const entries = (session.languagechips || []).map((chip) => ({
            short: chip.languageshort || String(chip.code || '').substring(0, 2).toUpperCase(),
            label: chip.languagelabel || chip.code || '',
        })).filter((entry) => {
            if (!entry.short || seen.has(entry.short)) {
                return false;
            }
            seen.add(entry.short);
            return true;
        });
        const overflow = Math.max(entries.length - maxVisible, 0);
        return {
            haschips: entries.length > 0,
            chips: entries.slice(0, maxVisible),
            hasoverflow: overflow > 0,
            overflow,
            overflowtooltip: entries.slice(maxVisible).map((e) => e.label).join(', '),
        };
    };

    const courseBodyContext = (course) => {
        const sessions = (course.sessions || []).map((session) => Object.assign({
            id: session.id,
            courseid: course.id,
            title: session.title || '',
            startat: session.startat || '',
            published: !!session.published_catalog,
        }, languageChipsContext(session)));
        return {
            id: course.id,
            title: course.title || '',
            canremove: !!course.can_remove,
            hassessions: sessions.length > 0,
            sessions,
        };
    };

    const courseCardContext = (course, expanded) => {
        const sessions = parseInt(course.session_count, 10) || 0;
        const published = parseInt(course.published_count, 10) || 0;
        return Object.assign(Cards.identityContext(course, {compact: true, lazy: true}), {
            id: course.id,
            typeclass: course.typeclass || 'unknown',
            expanded: !!expanded,
            sessioncountlabel: Cards.sessionCountLabel(sessions, strings),
            haspublished: published > 0,
            publishedcount: published,
            body: expanded ? courseBodyContext(course) : null,
        });
    };

    const filteredCourses = (root) => {
        const text = (root._filter || '').trim().toLowerCase();
        const publish = root._publishFilter || '';
        return (root._courses || []).filter((course) => {
            const published = (parseInt(course.published_count, 10) || 0) > 0;
            if ((publish === 'published' && !published) || (publish === 'unpublished' && published)) {
                return false;
            }
            return !text || (course.title || '').toLowerCase().includes(text)
                || (course.referencecode || '').toLowerCase().includes(text);
        });
    };

    const renderList = (root) => {
        const list = root.querySelector(SELECTORS.libraryList);
        if (!list) {
            return Promise.resolve();
        }
        const courses = filteredCourses(root);
        const visible = courses.slice(0, root._visibleCount);
        const remaining = courses.length - visible.length;
        return Cards.renderInto(list, 'local_ckls/catalogue_list', {
            hascourses: courses.length > 0,
            courses: visible.map((c) => courseCardContext(c, c.id === root._expandedCourseId)),
            hasremaining: remaining > 0,
            remaining,
        }).catch(Notification.exception);
    };

    const renderSummary = (root) => {
        const el = root.querySelector(SELECTORS.librarySummary);
        if (!el) {
            return;
        }
        const courses = root._courses || [];
        el.textContent = fill(strings.librarySummary, {
            courses: courses.length,
            sessions: courses.reduce((n, c) => n + (parseInt(c.session_count, 10) || 0), 0),
            published: courses.reduce((n, c) => n + (parseInt(c.published_count, 10) || 0), 0),
        });
    };

    const renderLibrary = (root) => {
        const container = root.querySelector(SELECTORS.library);
        if (!container) {
            return Promise.resolve();
        }
        if (!(root._courses || []).length) {
            return Cards.renderInto(container, 'local_ckls/catalogue_empty', {syncactive: isSyncActive(root)})
                .catch(Notification.exception);
        }
        if (!container.querySelector(SELECTORS.libraryList)) {
            const publish = root._publishFilter || '';
            return Cards.renderInto(container, 'local_ckls/catalogue_toolbar', {
                filter: root._filter || '',
                filterall: publish === '',
                filterpublished: publish === 'published',
                filterunpublished: publish === 'unpublished',
            }).then(() => {
                renderSummary(root);
                return renderList(root);
            }).catch(Notification.exception);
        }
        renderSummary(root);
        return renderList(root);
    };

    const loadLibrary = (root, {showLoading = false} = {}) => {
        const container = root.querySelector(SELECTORS.library);
        if (showLoading && container) {
            // Empty first so renderLibrary() renders into the whole container and supersedes the spinner.
            Cards.clear(container);
            Cards.renderInto(container, 'local_ckls/loading', {}).catch(Notification.exception);
        }
        return call('local_ckls_list_imported').then((response) => {
            root._courses = response.courses || [];
            return renderLibrary(root);
        }).then(() => root._courses).catch(Notification.exception);
    };

    const findCourse = (root, id) => (root._courses || []).find((c) => c.id === id);

    const toggleCourse = (root, button) => {
        const id = parseInt(button.dataset.courseId, 10);
        const card = button.closest('.capab-catalogue__course-card');
        const body = card.querySelector('.capab-catalogue__course-collapse');
        const expand = body.classList.contains('d-none');
        if (expand && root._expandedCourseId && root._expandedCourseId !== id) {
            const open = root.querySelector(`.capab-catalogue__course-card[data-course-id="${root._expandedCourseId}"]`);
            if (open) {
                open.querySelector('.capab-catalogue__course-collapse').classList.add('d-none');
                open.querySelector('[data-action="toggle-course"]').setAttribute('aria-expanded', 'false');
            }
        }
        root._expandedCourseId = expand ? id : null;
        if (expand) {
            Cards.renderInto(body, 'local_ckls/catalogue_course_body', courseBodyContext(findCourse(root, id) || {}))
                .catch(Notification.exception);
        } else {
            Cards.clear(body);
        }
        body.classList.toggle('d-none', !expand);
        button.setAttribute('aria-expanded', expand ? 'true' : 'false');
    };

    // Clear library.

    const renderBlockersPanel = (root, blockers) => {
        const region = root.querySelector(SELECTORS.clearBlockers);
        if (!region) {
            return Promise.resolve();
        }
        if (!blockers || !blockers.length) {
            Cards.clear(region);
            return Promise.resolve();
        }
        return Cards.renderInto(region, 'local_ckls/catalogue_blockers', {
            blockers: blockers.map((blocker) => ({
                label: blocker.activityname || blocker.sessiontitle || '',
                editurl: blocker.editurl || '',
                moodlecoursename: blocker.moodlecoursename || '',
            })),
        }).catch(Notification.exception);
    };

    const clearLibrary = (root) => {
        const input = window.prompt(`${strings.clearLibrary}\n\n${strings.clearConfirm}`);
        if (input === null) {
            return;
        }
        if (input !== 'DELETE') {
            Notification.addNotification({message: strings.clearConfirm, type: 'warning'});
            return;
        }
        call('local_ckls_clear_library').then((response) => {
            const blockers = response.blockers || [];
            const counts = {
                courses: parseInt(response.removed_courses, 10) || 0,
                sessions: parseInt(response.removed_sessions, 10) || 0,
            };
            let message = fill(strings.clearComplete, counts);
            let type = 'success';
            if (blockers.length) {
                type = 'warning';
                message = counts.courses || counts.sessions ? fill(strings.clearCompletePartial, counts) : strings.clearBlocked;
            }
            Notification.addNotification({message, type});
            renderBlockersPanel(root, blockers);
            root._expandedCourseId = null;
            return loadLibrary(root);
        }).catch(Notification.exception);
    };

    // Actions.

    const publishSessions = (root, action) => {
        const courseId = parseInt(action.dataset.courseId, 10);
        const publish = action.dataset.publish === '1';
        const ids = Array.from(root.querySelectorAll(`.session-check[data-course-id="${courseId}"]:checked`))
            .map((c) => parseInt(c.value, 10));
        if (!ids.length) {
            Notification.addNotification({message: strings.selectSession, type: 'warning'});
            return;
        }
        call('local_ckls_publish_sessions', {sessionids: ids, publish}).then(() => {
            Notification.addNotification({message: publish ? strings.publishedToast : strings.hiddenToast, type: 'success'});
            return loadLibrary(root);
        }).catch(Notification.exception);
    };

    const refreshCourse = (root, action) => {
        action.disabled = true;
        call('local_ckls_refresh_training', {localcourseid: parseInt(action.dataset.courseId, 10)}).then(() => {
            Notification.addNotification({message: strings.refreshComplete, type: 'success'});
            return loadLibrary(root);
        }).catch(Notification.exception).then(() => {
            action.disabled = false;
            return null;
        });
    };

    const removeCourse = (root, action) => {
        if (!window.confirm(strings.removeCourseConfirm.replace('{$a}', action.dataset.courseTitle || ''))) {
            return;
        }
        call('local_ckls_remove_course', {localcourseid: parseInt(action.dataset.courseId, 10)}).then(() => {
            Notification.addNotification({message: strings.removeComplete, type: 'success'});
            root._expandedCourseId = null;
            return loadLibrary(root);
        }).catch(Notification.exception);
    };

    const ACTIONS = {
        'toggle-course': toggleCourse,
        'show-more': (root) => {
            root._visibleCount += PAGE_SIZE;
            renderList(root);
        },
        'trigger-sync': (root) => triggerFullSync(root),
        'test-connection': testConnection,
        'refresh-library': (root) => {
            loadLibrary(root, {showLoading: true});
            pollStatus(root);
        },
        'clear-library': clearLibrary,
        'publish': publishSessions,
        'refresh': refreshCourse,
        'remove-course': removeCourse,
    };

    /**
     * Initialise the Capabl Catalogue page.
     *
     * @param {string} rootSelector
     * @param {object} initdata Sync state rendered by the page
     */
    const init = (rootSelector, initdata = {}) => {
        const root = document.querySelector(rootSelector);
        if (!root) {
            return;
        }
        root._sync = {inProgress: false, queued: false, phase: '', total: 0, done: 0, queuedAt: 0};
        root._visibleCount = PAGE_SIZE;
        root._expandedCourseId = null;
        root._filter = '';
        root._publishFilter = '';

        loadStrings().then(() => {
            loadLibrary(root, {showLoading: true});
            applyStatus(root, initdata.status || {});
            if (isSyncActive(root)) {
                startPolling(root);
            }
            return null;
        }).catch(Notification.exception);

        root.addEventListener('input', (e) => {
            if (e.target.matches(SELECTORS.libraryFilter)) {
                root._filter = e.target.value;
                root._visibleCount = PAGE_SIZE;
                renderList(root);
            }
        });

        root.addEventListener('change', (e) => {
            if (e.target.matches(SELECTORS.libraryPublishFilter)) {
                root._publishFilter = e.target.value;
                root._visibleCount = PAGE_SIZE;
                renderList(root);
            }
        });

        root.addEventListener('click', (e) => {
            const action = e.target.closest('[data-action]');
            if (action && ACTIONS[action.dataset.action] && !action.disabled) {
                ACTIONS[action.dataset.action](root, action);
            }
        });
    };

    return {init};
});

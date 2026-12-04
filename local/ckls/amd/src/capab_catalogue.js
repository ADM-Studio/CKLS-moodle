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
    'local_ckls/connection_check',
], function(Ajax, Notification, Str, ConnectionCheck) {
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
    };

    const SYNC_POLL_INTERVAL_MS = 3000;
    const CRON_HINT_AFTER_SEC = 120;
    const PAGE_SIZE = 25;
    const PHASES = ['courses', 'sessions', 'languages'];

    const STRING_KEYS = {
        syncingTitle: 'capab_syncing_title',
        syncingProgress: 'capab_syncing_progress',
        phaseCourses: 'capab_phase_courses',
        phaseSessions: 'capab_phase_sessions',
        phaseLanguages: 'capab_phase_languages',
        phaseStarting: 'capab_phase_starting',
        queuedTitle: 'capab_sync_queued_title',
        queuedHelp: 'capab_sync_queued_help',
        cronHint: 'capab_sync_cron_hint',
        filterLibrary: 'capab_filter_library',
        libraryEmptyFilter: 'capab_library_empty_filter',
        librarySummary: 'capab_library_summary',
        showMore: 'capab_show_more',
        sessionCountOne: 'capab_session_count_one',
        sessionCountMany: 'capab_session_count_many',
        loading: 'loading',
        removeCourse: 'capab_remove_course',
        removeCourseConfirm: 'capab_remove_course_confirm',
        removeComplete: 'capab_remove_complete',
        publishSelected: 'capab_publish_selected',
        hideSelected: 'capab_hide_selected',
        selectSession: 'capab_select_session',
        publishedToast: 'capab_published_toast',
        hiddenToast: 'capab_hidden_toast',
        refresh: 'capab_refresh',
        refreshComplete: 'capab_refresh_complete',
        syncQueuedToast: 'capab_sync_queued_toast',
        syncConfirm: 'capab_sync_confirm',
        syncSuccess: 'sync_success',
        syncFailed: 'sync_failed',
        syncDetails: 'capab_sync_details',
        emptyTitle: 'capab_synced_empty_title',
        emptyHelp: 'capab_synced_empty_help',
        syncNow: 'sync_now',
        clearLibrary: 'capab_clear_library',
        clearConfirm: 'capab_clear_confirm',
        clearComplete: 'capab_clear_complete',
        clearCompletePartial: 'capab_clear_complete_partial',
        clearBlocked: 'capab_clear_blocked',
        clearBlockersTitle: 'capab_clear_blockers_title',
        connectionOk: 'connection_ok',
        connectionFailed: 'connection_failed',
        connectionOkShort: 'capab_connection_ok',
        connectionFailedShort: 'capab_connection_failed',
        lastSync: 'capab_footer_last_sync',
        never: 'capab_footer_never',
        statusPublished: 'status_published',
        hidden: 'hidden',
        filterAll: 'filter_all',
        filterPublished: 'capab_filter_published',
        filterUnpublished: 'capab_filter_unpublished',
    };

    const strings = {};

    const call = (methodname, args = {}) => Ajax.call([{methodname, args}])[0];

    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text === null || text === undefined ? '' : String(text);
        return div.innerHTML;
    };

    const escapeAttr = (text) => escapeHtml(text).replace(/"/g, '&quot;');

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

    const renderSyncBanner = (sync) => {
        if (sync.queued) {
            const waited = Math.floor(Date.now() / 1000) - (sync.queuedAt || 0);
            const hint = waited > CRON_HINT_AFTER_SEC
                ? `<div class="small mt-1 fw-semibold">${escapeHtml(strings.cronHint)}</div>` : '';
            return `<div class="capab-catalogue__sync-banner alert alert-secondary d-flex gap-3 align-items-start mb-0">
                <div class="spinner-grow spinner-grow-sm flex-shrink-0 mt-1" role="status" aria-hidden="true"></div>
                <div>
                    <div class="fw-semibold">${escapeHtml(strings.queuedTitle)}</div>
                    <div class="small">${escapeHtml(strings.queuedHelp)}</div>${hint}
                </div>
            </div>`;
        }

        const step = PHASES.indexOf(sync.phase);
        const labels = [strings.phaseCourses, strings.phaseSessions, strings.phaseLanguages];
        const label = step >= 0 ? labels[step] : strings.phaseStarting;
        const total = sync.total || 0;
        const done = Math.min(sync.done || 0, total);
        const phasepct = total > 0 ? done / total : 0;
        const overall = step >= 0 ? Math.round(((step + phasepct) / PHASES.length) * 100) : 0;
        const counter = total > 0 ? fill(strings.syncingProgress, {done, total}) : '';

        return `<div class="capab-catalogue__sync-banner alert alert-info mb-0">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div class="spinner-border spinner-border-sm flex-shrink-0" role="status" aria-hidden="true"></div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold">${escapeHtml(strings.syncingTitle)}</div>
                    <div class="small">${escapeHtml(label)}</div>
                </div>
                <div class="small text-nowrap fw-semibold">${escapeHtml(counter)}</div>
            </div>
            <div class="progress" role="progressbar" aria-label="${escapeAttr(strings.syncingTitle)}"
                aria-valuenow="${overall}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width:${overall}%"></div>
            </div>
        </div>`;
    };

    const isSyncActive = (root) => root._sync.inProgress || root._sync.queued;

    const updateSyncUI = (root) => {
        const banner = root.querySelector(SELECTORS.syncProgress);
        const active = isSyncActive(root);
        if (banner) {
            banner.classList.toggle('d-none', !active);
            banner.innerHTML = active ? renderSyncBanner(root._sync) : '';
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

    const renderLanguageChips = (session, maxVisible = 5) => {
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

        let html = entries.slice(0, maxVisible).map((entry) => `<span class="local-ckls-chip local-ckls-chip--language"
            title="${escapeAttr(entry.label)}">${escapeHtml(entry.short)}</span>`).join('');
        if (entries.length > maxVisible) {
            const tooltip = entries.slice(maxVisible).map((e) => e.label).join(', ');
            html += `<span class="local-ckls-chip local-ckls-chip--language-more"
                title="${escapeAttr(tooltip)}">+${entries.length - maxVisible}</span>`;
        }
        return html;
    };

    const renderSessionRow = (session, courseId) => {
        const published = session.published_catalog;
        const chips = renderLanguageChips(session);
        const date = session.startat
            ? `<span class="capab-catalogue__session-date small text-muted">${escapeHtml(session.startat)}</span>` : '';
        return `<li class="list-group-item capab-catalogue__session-row d-flex">
            <input type="checkbox" class="form-check-input flex-shrink-0 mt-0 session-check"
                data-course-id="${courseId}" value="${session.id}" aria-label="${escapeAttr(session.title)}">
            <span class="capab-catalogue__session-title">${escapeHtml(session.title)}</span>
            <div class="capab-catalogue__session-meta">
                ${chips ? `<div class="capab-catalogue__session-chips">${chips}</div>` : ''}
                ${date}
                <span class="badge ${published ? 'bg-success' : 'bg-secondary'}">
                    ${escapeHtml(published ? strings.statusPublished : strings.hidden)}</span>
            </div>
        </li>`;
    };

    const renderCardThumb = (card) => {
        if (card.hasimage) {
            return `<img src="${escapeAttr(card.pictureurl)}" alt="" aria-hidden="true" loading="lazy"
                class="capab-catalogue__card-thumb flex-shrink-0">`;
        }
        return '<div class="capab-catalogue__card-thumb flex-shrink-0 capab-catalogue__card-thumb--placeholder"' +
            ' aria-hidden="true"></div>';
    };

    const renderCourseSummary = (course) => {
        const meta = [course.typelabel, course.duration, course.referencecode].filter(Boolean).join(' · ');
        const sessions = parseInt(course.session_count, 10) || 0;
        const published = parseInt(course.published_count, 10) || 0;
        const desc = course.descriptionexcerpt
            ? `<p class="capab-catalogue__card-desc local-ckls-card-excerpt small text-muted mb-0"
                title="${escapeAttr(course.descriptionfull || '')}">${escapeHtml(course.descriptionexcerpt)}</p>` : '';
        return `<div class="capab-catalogue__card-media">
            ${renderCardThumb(course)}
            <div class="capab-catalogue__card-content min-w-0">
                <div class="fw-semibold local-ckls-card-title mb-1">${escapeHtml(course.title)}</div>
                ${meta ? `<div class="capab-catalogue__card-meta small text-muted mb-1">${escapeHtml(meta)}</div>` : ''}
                ${desc}
            </div>
            <div class="capab-catalogue__card-counts text-end small flex-shrink-0">
                <div class="text-muted text-nowrap">${escapeHtml(sessions === 1
                    ? strings.sessionCountOne : strings.sessionCountMany.replace('{$a}', String(sessions)))}</div>
                ${published > 0 ? `<span class="badge bg-success">${published} ${escapeHtml(strings.statusPublished)}</span>` : ''}
            </div>
        </div>`;
    };

    const renderCourseBody = (course) => {
        const sessions = (course.sessions || []).map((s) => renderSessionRow(s, course.id)).join('');
        const remove = `<button type="button" class="btn btn-sm btn-link text-danger" data-action="remove-course"
            data-course-id="${course.id}" data-course-title="${escapeAttr(course.title)}"
            ${course.can_remove ? '' : 'disabled'}>${escapeHtml(strings.removeCourse)}</button>`;
        return `<div class="capab-catalogue__course-body border-top px-4 py-3">
            ${sessions ? `<ul class="list-group list-group-flush capab-catalogue__sessions mb-3">${sessions}</ul>` : ''}
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="capab-catalogue__actions">
                    <button type="button" class="btn btn-sm btn-success" data-action="publish"
                        data-course-id="${course.id}" data-publish="1">${escapeHtml(strings.publishSelected)}</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-action="publish"
                        data-course-id="${course.id}" data-publish="0">${escapeHtml(strings.hideSelected)}</button>
                </div>
                <div class="capab-catalogue__actions">
                    <button type="button" class="btn btn-sm btn-link" data-action="refresh"
                        data-course-id="${course.id}">${escapeHtml(strings.refresh)}</button>
                    ${remove}
                </div>
            </div>
        </div>`;
    };

    const renderCourseCard = (course, expanded) => `<div class="capab-catalogue__course-card card mb-2
        local-ckls-card--type-${escapeAttr(course.typeclass || 'unknown')}" data-course-id="${course.id}">
        <button type="button" class="capab-catalogue__course-card-toggle btn text-body w-100 text-start p-0"
            data-action="toggle-course" data-course-id="${course.id}" aria-expanded="${expanded}">
            <div class="card-body px-4 py-3">${renderCourseSummary(course)}</div>
        </button>
        <div class="capab-catalogue__course-collapse ${expanded ? '' : 'd-none'}">
            ${expanded ? renderCourseBody(course) : ''}
        </div>
    </div>`;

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
            return;
        }
        const courses = filteredCourses(root);
        if (!courses.length) {
            list.innerHTML = `<p class="text-muted my-4 text-center">${escapeHtml(strings.libraryEmptyFilter)}</p>`;
            return;
        }
        const visible = courses.slice(0, root._visibleCount);
        const remaining = courses.length - visible.length;
        list.innerHTML = visible.map((c) => renderCourseCard(c, c.id === root._expandedCourseId)).join('') +
            (remaining > 0 ? `<div class="text-center mt-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-action="show-more">
                    ${escapeHtml(strings.showMore.replace('{$a}', String(remaining)))}</button>
            </div>` : '');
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

    const renderEmpty = (root) => `<div class="capab-catalogue__empty card border-0 text-center p-5">
        <h3 class="h5 mb-2">${escapeHtml(strings.emptyTitle)}</h3>
        <p class="text-muted mb-4">${escapeHtml(strings.emptyHelp)}</p>
        <div><button type="button" class="btn btn-primary" data-action="trigger-sync"
            ${isSyncActive(root) ? 'disabled' : ''}>${escapeHtml(strings.syncNow)}</button></div>
    </div>`;

    const renderLibrary = (root) => {
        const container = root.querySelector(SELECTORS.library);
        if (!container) {
            return;
        }
        if (!(root._courses || []).length) {
            container.innerHTML = renderEmpty(root);
            return;
        }
        if (!container.querySelector(SELECTORS.libraryList)) {
            const options = [['', strings.filterAll], ['published', strings.filterPublished],
                ['unpublished', strings.filterUnpublished]].map(([value, label]) =>
                `<option value="${value}"${value === root._publishFilter ? ' selected' : ''}>${escapeHtml(label)}</option>`
            ).join('');
            container.innerHTML = `<div class="capab-catalogue__toolbar mb-3">
                <input type="search" class="form-control form-control-sm" data-region="capab-library-filter"
                    placeholder="${escapeAttr(strings.filterLibrary)}" aria-label="${escapeAttr(strings.filterLibrary)}"
                    value="${escapeAttr(root._filter || '')}">
                <select class="form-select form-select-sm" data-region="capab-library-publish-filter"
                    aria-label="${escapeAttr(strings.filterPublished)}">${options}</select>
                <span class="small text-muted ms-auto" data-region="capab-library-summary"></span>
            </div>
            <div data-region="capab-library-list"></div>`;
        }
        renderSummary(root);
        renderList(root);
    };

    const loadLibrary = (root, {showLoading = false} = {}) => {
        const container = root.querySelector(SELECTORS.library);
        if (showLoading && container) {
            container.innerHTML = `<div class="text-center py-5 text-muted">
                <div class="spinner-border spinner-border-sm me-2" role="status"></div>${escapeHtml(strings.loading)}</div>`;
        }
        return call('local_ckls_list_imported').then((response) => {
            root._courses = response.courses || [];
            if (!root._courses.length && container) {
                container.innerHTML = '';
            }
            renderLibrary(root);
            return root._courses;
        }).catch(Notification.exception);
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
        body.innerHTML = expand ? renderCourseBody(findCourse(root, id) || {}) : '';
        body.classList.toggle('d-none', !expand);
        button.setAttribute('aria-expanded', expand ? 'true' : 'false');
    };

    // Clear library.

    const renderBlockersPanel = (root, blockers) => {
        root.querySelector('[data-region="capab-clear-blockers"]')?.remove();
        if (!blockers || !blockers.length) {
            return;
        }
        const panel = document.createElement('div');
        panel.className = 'capab-catalogue__blockers alert alert-warning mt-3';
        panel.setAttribute('data-region', 'capab-clear-blockers');
        const title = document.createElement('h3');
        title.className = 'h6 mb-2';
        title.textContent = strings.clearBlockersTitle;
        const intro = document.createElement('p');
        intro.className = 'mb-2 small';
        intro.textContent = strings.clearBlocked;
        const list = document.createElement('ul');
        list.className = 'mb-0';
        blockers.forEach((blocker) => {
            const item = document.createElement('li');
            const label = blocker.activityname || blocker.sessiontitle || '';
            if (blocker.editurl) {
                const link = document.createElement('a');
                link.href = blocker.editurl;
                link.textContent = label;
                item.appendChild(link);
            } else {
                item.textContent = label;
            }
            if (blocker.moodlecoursename) {
                item.appendChild(document.createTextNode(` — ${blocker.moodlecoursename}`));
            }
            list.appendChild(item);
        });
        panel.append(title, intro, list);
        root.querySelector(SELECTORS.library).before(panel);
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

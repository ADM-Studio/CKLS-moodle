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
 * Training and session picker for the CKLS activity settings form.
 *
 * @module     mod_ckls/formpicker
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([
    'local_ckls/catalogue_cards',
    'core/ajax',
    'core/config',
    'core/notification',
    'core/str',
], function(Cards, Ajax, cfg, Notification, Str) {
    const DEBOUNCE_MS = 300;

    const callCatalog = (query, includesessionid) => Ajax.call([{
        methodname: 'local_ckls_list_published_catalog',
        args: {
            query: query || '',
            includesessionid: includesessionid || 0,
        },
    }])[0];

    const callLinkedSession = (sessionid) => Ajax.call([{
        methodname: 'local_ckls_get_linked_session',
        args: {sessionid: sessionid},
    }])[0];

    const getStrings = () => Str.get_strings([
        {key: 'catalogsearch', component: 'ckls'},
        {key: 'catalogempty', component: 'ckls'},
        {key: 'catalogsessionunavailable', component: 'ckls'},
        {key: 'change_training', component: 'ckls'},
        {key: 'ckls_form_help', component: 'ckls'},
        {key: 'linked_training_summary', component: 'ckls'},
        {key: 'session_label', component: 'ckls'},
        {key: 'picker_tab_available', component: 'ckls'},
        {key: 'picker_tab_available_count', component: 'ckls'},
        {key: 'picker_tab_search', component: 'ckls'},
        {key: 'picker_filter_available', component: 'ckls'},
        {key: 'picker_search_hint', component: 'ckls'},
        {key: 'picker_choose_session', component: 'ckls'},
        {key: 'picker_session_count_one', component: 'ckls'},
        {key: 'picker_session_count_many', component: 'ckls'},
        {key: 'picker_loading', component: 'ckls'},
    ]);

    const mergeLinkedCourseIntoCatalog = (catalog, linked) => {
        if (!linked || !linked.course || !linked.session) {
            return catalog;
        }
        const courseid = String(linked.course.id);
        let course = catalog.courses.find((c) => String(c.id) === courseid);
        if (!course) {
            course = Object.assign({}, linked.course, {sessions: []});
            catalog.courses.unshift(course);
        }
        const sessionid = String(linked.session.id);
        if (!course.sessions.find((s) => String(s.id) === sessionid)) {
            course.sessions.unshift(linked.session);
        }
        return catalog;
    };

    const filterCourses = (courses, filter) => {
        const normalized = (filter || '').trim().toLowerCase();
        if (!normalized) {
            return courses;
        }
        return courses.filter((course) => {
            const title = (course.title || '').toLowerCase();
            const code = (course.referencecode || '').toLowerCase();
            return title.includes(normalized) || code.includes(normalized);
        });
    };

    const buildPickerShell = (root, strings, editMode) => {
        const collapsedClass = editMode ? 'd-none' : '';
        root.innerHTML = `
            ${editMode ? `<div data-region="ckls-linked-summary" class="mb-3"></div>
            <div class="mb-3 local-ckls-change-training-row">
                <button type="button" class="btn btn-outline-secondary local-ckls-change-training" data-action="toggle-picker">
                    ${Cards.escapeHtml(strings.change_training)}
                </button>
            </div>` : ''}
            <div class="local-ckls-picker-shell border rounded p-3 ${collapsedClass}" data-region="ckls-picker-fields">
                <p class="text-muted small mb-3">${Cards.escapeHtml(strings.ckls_form_help)}</p>
                <ul class="nav nav-tabs capab-catalogue__tabs local-ckls-picker-tabs mb-3" role="tablist"
                    data-region="ckls-picker-tabs">
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link active" role="tab"
                            data-action="switch-tab" data-tab="available"
                            aria-selected="true" data-region="ckls-tab-available-label">
                            ${Cards.escapeHtml(strings.picker_tab_available)}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link" role="tab"
                            data-action="switch-tab" data-tab="search"
                            aria-selected="false">
                            ${Cards.escapeHtml(strings.picker_tab_search)}
                        </button>
                    </li>
                </ul>
                <div data-tab-panel="available" data-region="ckls-tab-panel-available">
                    <div class="local-ckls-picker-toolbar mb-3">
                        <label class="visually-hidden" for="ckls-available-filter">
                            ${Cards.escapeHtml(strings.picker_filter_available)}
                        </label>
                        <input type="search" id="ckls-available-filter" class="form-control"
                            placeholder="${Cards.escapeAttr(strings.picker_filter_available)}" autocomplete="off"
                            data-region="ckls-available-filter">
                    </div>
                    <div data-region="ckls-available-list"></div>
                </div>
                <div class="d-none" data-tab-panel="search" data-region="ckls-tab-panel-search">
                    <div class="local-ckls-picker-toolbar mb-3">
                        <label class="visually-hidden" for="ckls-search-input">${Cards.escapeHtml(strings.catalogsearch)}</label>
                        <input type="search" id="ckls-search-input" class="form-control"
                            placeholder="${Cards.escapeAttr(strings.catalogsearch)}" autocomplete="off"
                            data-region="ckls-search-input">
                    </div>
                    <p class="text-muted small mb-3" data-region="ckls-search-hint">
                        ${Cards.escapeHtml(strings.picker_search_hint)}
                    </p>
                    <div data-region="ckls-search-list"></div>
                </div>
                <div class="local-ckls-picker-loading text-center py-4 text-muted d-none" data-region="ckls-loading"
                    aria-live="polite">
                    <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                    ${Cards.escapeHtml(strings.picker_loading)}
                </div>
                <div class="alert alert-warning d-none mt-3" data-region="ckls-unavailable" role="alert"></div>
                <p class="text-muted d-none mt-3 mb-0" data-region="ckls-empty">${Cards.escapeHtml(strings.catalogempty)}</p>
            </div>
        `;
    };

    const init = (config) => {
        const options = typeof config === 'object' && config !== null ? config : {sessionId: config || 0};
        const root = document.querySelector('[data-region="ckls-catalog-picker"]');
        const sessionIdField = document.querySelector('#id_ckls_sessionid')
            || document.querySelector('input[name="ckls_sessionid"]');
        if (!root || !sessionIdField) {
            return;
        }

        let availableCatalog = {courses: []};
        let searchCatalog = {courses: []};
        let debounceTimer = null;
        let linkedSnapshot = null;
        const editMode = options.editMode || root.dataset.editMode === '1';
        const courseId = options.courseId || parseInt(root.dataset.courseId || '0', 10) || 0;
        let linkedSessionId = options.sessionId
            || parseInt(root.dataset.sessionId || '0', 10)
            || parseInt(sessionIdField.value || '0', 10)
            || 0;

        root._activeTab = 'available';
        root._availableFilter = '';
        root._searchQuery = '';
        root._expandedCourseId = null;
        root._loading = false;

        const displayLinkStyle = options.displayLink
            || parseInt(root.dataset.displayLink || '3', 10);

        const previewRegion = () => document.querySelector('[data-region="ckls-activity-preview"]');
        const displayStyleField = () => document.querySelector('#id_displaystyle')
            || document.querySelector('select[name="displaystyle"]');
        const showOnCoursePageField = () => document.querySelector('#id_showoncoursepage')
            || document.querySelector('input[name="showoncoursepage"]');

        const getDisplayStyle = () => {
            const field = displayStyleField();
            if (field) {
                return parseInt(field.value, 10) || 0;
            }
            return options.displayStyle
                || parseInt(root.dataset.displayStyle || String(1), 10);
        };

        const getShowOnCoursePage = () => {
            const field = showOnCoursePageField();
            if (!field) {
                return 1;
            }
            return field.checked ? 1 : 0;
        };

        const getActivityName = () => {
            const nameField = document.querySelector('#id_name')
                || document.querySelector('input[name="name"]');
            return nameField ? nameField.value.trim() : '';
        };

        const syncShowOnCoursePageField = () => {
            const field = showOnCoursePageField();
            if (!field) {
                return;
            }
            const linkOnly = getDisplayStyle() === displayLinkStyle;
            const row = field.closest('.fitem') || field.closest('.form-group');
            if (row) {
                row.classList.toggle('text-muted', linkOnly);
            }
            field.disabled = linkOnly;
            if (linkOnly) {
                field.checked = false;
            }
        };

        const setPreviewContent = (region, html) => {
            if (!region) {
                return;
            }
            Str.get_string('activity_preview', 'ckls').then((label) => {
                region.innerHTML = `<h4 class="h6 text-muted mb-2">${Cards.escapeHtml(label)}</h4>${html.trim()}`;
            }).catch(() => {
                region.innerHTML = html.trim();
            });
        };

        const refreshPreview = (sessionId) => {
            const region = previewRegion();
            if (!region || !sessionId || sessionId === '0') {
                if (region && !editMode) {
                    region.innerHTML = '';
                }
                return Promise.resolve();
            }
            const displaystyle = getDisplayStyle();
            const showoncoursepage = getShowOnCoursePage();
            const activityname = encodeURIComponent(getActivityName());
            const courseparam = courseId ? `&course=${courseId}` : '';
            const url = `${cfg.wwwroot}/mod/ckls/previewcard.php?sessionid=${sessionId}`
                + `&displaystyle=${displaystyle}${courseparam}`
                + `&showoncoursepage=${showoncoursepage}&name=${activityname}`;
            return fetch(url, {credentials: 'same-origin'})
                .then((response) => {
                    if (!response.ok) {
                        return;
                    }
                    return response.text();
                })
                .then((html) => {
                    if (!region || html === undefined || !html.trim()) {
                        return;
                    }
                    setPreviewContent(region, html);
                })
                .catch(() => {});
        };

        getStrings().then((strings) => {
            const stringmap = {
                catalogsearch: strings[0],
                catalogempty: strings[1],
                catalogsessionunavailable: strings[2],
                change_training: strings[3],
                ckls_form_help: strings[4],
                linkedTrainingSummary: strings[5],
                sessionLabel: strings[6],
                picker_tab_available: strings[7],
                picker_tab_available_count: strings[8],
                picker_tab_search: strings[9],
                picker_filter_available: strings[10],
                picker_search_hint: strings[11],
                chooseSession: strings[12],
                sessionCountOne: strings[13],
                sessionCountMany: strings[14],
                picker_loading: strings[15],
            };

            buildPickerShell(root, stringmap, editMode);

            const pickerFields = root.querySelector('[data-region="ckls-picker-fields"]');
            const linkedSummaryRegion = root.querySelector('[data-region="ckls-linked-summary"]');
            const availableList = root.querySelector('[data-region="ckls-available-list"]');
            const searchList = root.querySelector('[data-region="ckls-search-list"]');
            const availableFilterInput = root.querySelector('[data-region="ckls-available-filter"]');
            const searchInput = root.querySelector('[data-region="ckls-search-input"]');
            const searchHint = root.querySelector('[data-region="ckls-search-hint"]');
            const emptyMessage = root.querySelector('[data-region="ckls-empty"]');
            const unavailableAlert = root.querySelector('[data-region="ckls-unavailable"]');
            const loadingEl = root.querySelector('[data-region="ckls-loading"]');
            const changeBtn = root.querySelector('[data-action="toggle-picker"]');
            const tabAvailableLabel = root.querySelector('[data-region="ckls-tab-available-label"]');
            const panelAvailable = root.querySelector('[data-region="ckls-tab-panel-available"]');
            const panelSearch = root.querySelector('[data-region="ckls-tab-panel-search"]');

            const cardStrings = {
                chooseSession: stringmap.chooseSession,
                sessionCountOne: stringmap.sessionCountOne,
                sessionCountMany: stringmap.sessionCountMany,
                linkedTrainingSummary: stringmap.linkedTrainingSummary,
                sessionLabel: stringmap.sessionLabel,
            };

            const setLoading = (loading) => {
                root._loading = loading;
                if (loadingEl) {
                    loadingEl.classList.toggle('d-none', !loading);
                }
            };

            const updateAvailableTabLabel = (count) => {
                if (!tabAvailableLabel) {
                    return;
                }
                tabAvailableLabel.textContent = count > 0
                    ? stringmap.picker_tab_available_count.replace('{$a}', String(count))
                    : stringmap.picker_tab_available;
            };

            const getSelectedSessionId = () => sessionIdField.value || '0';

            const findSessionInCatalog = (catalog, sessionId) => {
                for (const course of catalog.courses || []) {
                    const session = (course.sessions || []).find((s) => String(s.id) === String(sessionId));
                    if (session) {
                        return {course, session};
                    }
                }
                return null;
            };

            const findSessionInAnyCatalog = (sessionId) => {
                return findSessionInCatalog(availableCatalog, sessionId)
                    || findSessionInCatalog(searchCatalog, sessionId);
            };

            const renderCourseList = (container, courses, expandedCourseId) => {
                if (!container) {
                    return;
                }
                const selectedSessionId = getSelectedSessionId();
                if (!courses.length) {
                    container.innerHTML = '';
                    return;
                }
                container.innerHTML = courses.map((course) => Cards.renderPickerCourseCard(course, {
                    expanded: String(expandedCourseId) === String(course.id),
                    selectedSessionId,
                    strings: cardStrings,
                    idPrefix: container === searchList ? 'ckls-search-course' : 'ckls-picker-course',
                })).join('');
            };

            const updateEmptyState = () => {
                let showEmpty = false;
                if (root._activeTab === 'available') {
                    const filtered = filterCourses(availableCatalog.courses || [], root._availableFilter);
                    showEmpty = !root._loading && filtered.length === 0;
                } else if (root._searchQuery.trim()) {
                    showEmpty = !root._loading && (searchCatalog.courses || []).length === 0;
                } else {
                    showEmpty = false;
                }
                emptyMessage.classList.toggle('d-none', !showEmpty);
            };

            const renderAvailableList = () => {
                const filtered = filterCourses(availableCatalog.courses || [], root._availableFilter);
                let expandedId = root._expandedCourseId;
                const selectedId = getSelectedSessionId();
                if (selectedId && selectedId !== '0') {
                    const match = findSessionInCatalog({courses: filtered}, selectedId);
                    if (match) {
                        expandedId = match.course.id;
                    }
                }
                renderCourseList(availableList, filtered, expandedId);
                updateEmptyState();
            };

            const renderSearchList = () => {
                const query = root._searchQuery.trim();
                if (!query) {
                    if (searchList) {
                        searchList.innerHTML = '';
                    }
                    if (searchHint) {
                        searchHint.classList.remove('d-none');
                    }
                    emptyMessage.classList.add('d-none');
                    return;
                }
                if (searchHint) {
                    searchHint.classList.add('d-none');
                }
                let expandedId = root._expandedCourseId;
                const selectedId = getSelectedSessionId();
                if (selectedId && selectedId !== '0') {
                    const match = findSessionInCatalog(searchCatalog, selectedId);
                    if (match) {
                        expandedId = match.course.id;
                    }
                }
                renderCourseList(searchList, searchCatalog.courses || [], expandedId);
                updateEmptyState();
            };

            const refreshLists = () => {
                if (root._activeTab === 'available') {
                    renderAvailableList();
                } else {
                    renderSearchList();
                }
            };

            const renderLinkedSummary = () => {
                if (!linkedSummaryRegion || !linkedSnapshot) {
                    return;
                }
                linkedSummaryRegion.innerHTML = Cards.renderLinkedSummary(linkedSnapshot, cardStrings);
            };

            const switchTab = (tab) => {
                root._activeTab = tab;
                root.querySelectorAll('[data-action="switch-tab"]').forEach((btn) => {
                    const isActive = btn.dataset.tab === tab;
                    btn.classList.toggle('active', isActive);
                    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
                if (panelAvailable) {
                    panelAvailable.classList.toggle('d-none', tab !== 'available');
                }
                if (panelSearch) {
                    panelSearch.classList.toggle('d-none', tab !== 'search');
                }
                refreshLists();
            };

            const toggleCourse = (courseId) => {
                const isExpanded = String(root._expandedCourseId) === String(courseId);
                root._expandedCourseId = isExpanded ? null : courseId;
                refreshLists();
            };

            const getNameField = () => document.querySelector('#id_name')
                || document.querySelector('input[name="name"]');

            const updateActivityName = (courseTitle) => {
                const nameField = getNameField();
                if (nameField && courseTitle) {
                    nameField.value = courseTitle;
                }
            };

            const applySessionSelection = (sessionId) => {
                sessionIdField.value = sessionId || '0';
                sessionIdField.dispatchEvent(new Event('change', {bubbles: true}));
                if (!sessionId || sessionId === '0') {
                    refreshLists();
                    return;
                }
                const match = findSessionInAnyCatalog(sessionId);
                if (match) {
                    root._expandedCourseId = match.course.id;
                    updateActivityName(match.course.title);
                }
                refreshLists();
                refreshPreview(sessionId);
            };

            const showUnavailableWarning = (sessionId, reason) => {
                if (!sessionId || sessionId === '0') {
                    unavailableAlert.classList.add('d-none');
                    return;
                }
                const text = reason || `${stringmap.catalogsessionunavailable} (ID: ${sessionId})`;
                unavailableAlert.textContent = text;
                unavailableAlert.classList.remove('d-none');
            };

            const reapplyLinkedSnapshot = (sessionId) => {
                if (!linkedSnapshot || !sessionId || sessionId === '0') {
                    return false;
                }
                availableCatalog = mergeLinkedCourseIntoCatalog(availableCatalog, linkedSnapshot);
                applySessionSelection(linkedSnapshot.session.id);
                if (!linkedSnapshot.published) {
                    showUnavailableWarning(String(linkedSnapshot.session.id), linkedSnapshot.unavailablereason);
                }
                renderLinkedSummary();
                return true;
            };

            const applyLinkedSelection = (linked) => {
                if (!linked || !linked.course || !linked.session) {
                    return;
                }
                linkedSnapshot = linked;
                availableCatalog = mergeLinkedCourseIntoCatalog(availableCatalog, linked);
                applySessionSelection(linked.session.id);
                if (!linked.published) {
                    showUnavailableWarning(String(linked.session.id), linked.unavailablereason);
                } else {
                    unavailableAlert.classList.add('d-none');
                }
                renderLinkedSummary();
            };

            const resolveIncludeSessionId = (preserveSelection) => {
                const resolvedId = parseInt(sessionIdField.value, 10) || linkedSessionId;
                return preserveSelection ? resolvedId : linkedSessionId;
            };

            const loadAvailableCatalog = (preserveSelection = true) => {
                const includeId = resolveIncludeSessionId(preserveSelection);
                setLoading(true);
                return callCatalog('', includeId).then((response) => {
                    availableCatalog = response || {courses: []};
                    updateAvailableTabLabel((availableCatalog.courses || []).length);

                    const currentId = preserveSelection ? (sessionIdField.value || String(linkedSessionId)) : '0';
                    if (currentId && currentId !== '0') {
                        let match = findSessionInCatalog(availableCatalog, currentId);
                        if (!match && linkedSnapshot) {
                            reapplyLinkedSnapshot(currentId);
                            match = findSessionInCatalog(availableCatalog, currentId);
                        }
                        if (match) {
                            root._expandedCourseId = match.course.id;
                            unavailableAlert.classList.add('d-none');
                        } else if (linkedSessionId && String(currentId) === String(linkedSessionId)) {
                            if (!reapplyLinkedSnapshot(currentId)) {
                                showUnavailableWarning(currentId);
                            }
                        }
                    } else if (!preserveSelection && linkedSnapshot && linkedSessionId > 0) {
                        reapplyLinkedSnapshot(String(linkedSessionId));
                    }

                    renderAvailableList();
                    setLoading(false);
                }).catch((err) => {
                    setLoading(false);
                    Notification.exception(err);
                });
            };

            const loadSearchCatalog = (query, preserveSelection = true) => {
                root._searchQuery = query || '';
                const trimmed = root._searchQuery.trim();
                if (!trimmed) {
                    searchCatalog = {courses: []};
                    renderSearchList();
                    return Promise.resolve();
                }

                const includeId = resolveIncludeSessionId(preserveSelection);
                setLoading(true);
                return callCatalog(trimmed, includeId).then((response) => {
                    searchCatalog = response || {courses: []};
                    const currentId = getSelectedSessionId();
                    if (currentId && currentId !== '0') {
                        const match = findSessionInCatalog(searchCatalog, currentId);
                        if (match) {
                            root._expandedCourseId = match.course.id;
                        }
                    }
                    renderSearchList();
                    setLoading(false);
                }).catch((err) => {
                    setLoading(false);
                    Notification.exception(err);
                });
            };

            if (changeBtn && pickerFields) {
                changeBtn.addEventListener('click', () => {
                    pickerFields.classList.toggle('d-none');
                    if (!pickerFields.classList.contains('d-none')) {
                        if (root._activeTab === 'search' && searchInput) {
                            searchInput.focus();
                        } else if (availableFilterInput) {
                            availableFilterInput.focus();
                        }
                    }
                });
            }

            root.addEventListener('click', (event) => {
                const tabBtn = event.target.closest('[data-action="switch-tab"]');
                if (tabBtn && root.contains(tabBtn)) {
                    switchTab(tabBtn.dataset.tab);
                    return;
                }

                const toggleBtn = event.target.closest('[data-action="toggle-course"]');
                if (toggleBtn && root.contains(toggleBtn)) {
                    event.preventDefault();
                    toggleCourse(toggleBtn.dataset.courseId);
                }
            });

            root.addEventListener('change', (event) => {
                const radio = event.target.closest('.local-ckls-picker-session-radio');
                if (radio && root.contains(radio)) {
                    applySessionSelection(radio.value);
                    unavailableAlert.classList.add('d-none');
                }
            });

            if (availableFilterInput) {
                availableFilterInput.addEventListener('input', () => {
                    root._availableFilter = availableFilterInput.value;
                    renderAvailableList();
                });
            }

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(() => {
                        loadSearchCatalog(searchInput.value.trim(), true);
                    }, DEBOUNCE_MS);
                });
            }

            const displayField = displayStyleField();
            if (displayField) {
                displayField.addEventListener('change', () => {
                    syncShowOnCoursePageField();
                    const sid = sessionIdField.value;
                    if (sid && sid !== '0') {
                        refreshPreview(sid);
                    }
                });
                syncShowOnCoursePageField();
            }

            const showOnCourseField = showOnCoursePageField();
            if (showOnCourseField) {
                showOnCourseField.addEventListener('change', () => {
                    const sid = sessionIdField.value;
                    if (sid && sid !== '0') {
                        refreshPreview(sid);
                    }
                });
            }

            if (linkedSessionId <= 0 && parseInt(sessionIdField.value, 10) > 0) {
                linkedSessionId = parseInt(sessionIdField.value, 10);
            }

            const bootstrap = linkedSessionId > 0
                ? loadAvailableCatalog(true).then(() => callLinkedSession(linkedSessionId))
                    .then((linked) => {
                        applyLinkedSelection(linked);
                        return loadAvailableCatalog(true);
                    })
                    .then(() => refreshPreview(linkedSessionId))
                    .catch(() => loadAvailableCatalog(true))
                : loadAvailableCatalog(false);

            bootstrap.catch(Notification.exception);

            const form = root.closest('form');
            if (form) {
                form.addEventListener('submit', () => {
                    applySessionSelection(sessionIdField.value);
                }, true);
            }
        }).catch(Notification.exception);
    };

    return {init};
});

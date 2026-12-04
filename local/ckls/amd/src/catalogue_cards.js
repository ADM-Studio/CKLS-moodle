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
 * Course and session card renderers shared by the CKLS picker interfaces.
 *
 * @module     local_ckls/catalogue_cards
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    };

    const escapeAttr = (text) => escapeHtml(text).replace(/"/g, '&quot;');

    const renderCardThumb = (card, extraClass = '') => {
        const cls = `capab-catalogue__card-thumb flex-shrink-0 ${extraClass}`.trim();
        if (card.hasimage) {
            return `<img src="${escapeAttr(card.pictureurl)}" alt="" class="${escapeAttr(cls)}" aria-hidden="true">`;
        }
        return `<div class="${escapeAttr(cls)} capab-catalogue__card-thumb--placeholder" aria-hidden="true"></div>`;
    };

    const renderCardMeta = (card) => {
        const parts = [card.typelabel, card.duration, card.referencecode || card.code].filter(Boolean);
        if (!parts.length) {
            return '';
        }
        return `<div class="capab-catalogue__card-meta small text-muted mb-2">${escapeHtml(parts.join(' · '))}</div>`;
    };

    const renderCardDescription = (card, lines = 2) => {
        if (!card.descriptionexcerpt) {
            return '';
        }
        const lineClass = lines === 1 ? 'capab-catalogue__card-desc--1' : 'local-ckls-card-excerpt';
        const titleAttr = card.descriptionfull ? ` title="${escapeAttr(card.descriptionfull)}"` : '';
        const excerpt = escapeHtml(card.descriptionexcerpt);
        return `<p class="capab-catalogue__card-desc ${lineClass} small text-muted mb-0"${titleAttr}>${excerpt}</p>`;
    };

    const renderCourseIdentity = (card, options = {}) => {
        const {showCta = false, ctaHtml = '', lines = 2, ctaRegion = '', includeMeta = true} = options;
        const ctaAttrs = ctaRegion ? ` data-region="${escapeAttr(ctaRegion)}"` : '';
        return `<div class="capab-catalogue__card-media">
            ${renderCardThumb(card)}
            <div class="capab-catalogue__card-content min-w-0">
                <div class="fw-semibold local-ckls-card-title mb-2">${escapeHtml(card.title)}</div>
                ${includeMeta ? renderCardMeta(card) : ''}
                ${renderCardDescription(card, lines)}
            </div>
            ${showCta ? `<div class="capab-catalogue__card-cta"${ctaAttrs}>${ctaHtml}</div>` : ''}
        </div>`;
    };

    const renderSessionCount = (count, strings = {}) => {
        const n = parseInt(count, 10) || 0;
        if (n === 1) {
            return strings.sessionCountOne || '';
        }
        const template = strings.sessionCountMany || '';
        return template.replace('{$a}', String(n));
    };

    const renderPickerCourseMeta = (course, strings = {}) => {
        const sessionCount = (course.sessions || []).length;
        const parts = [
            course.typelabel,
            course.duration,
            course.referencecode,
            renderSessionCount(sessionCount, strings),
        ].filter(Boolean);
        if (!parts.length) {
            return '';
        }
        return `<div class="capab-catalogue__course-meta small text-muted mb-2">${escapeHtml(parts.join(' · '))}</div>`;
    };

    const renderLinkSessionRow = (session, options = {}) => {
        const {
            checked = false,
            inputName = 'ckls-picker-session',
            courseId = '',
        } = options;

        const statusBadge = session.status
            ? `<span class="badge capab-catalogue__session-status bg-light text-dark border">${escapeHtml(session.status)}</span>`
            : '';
        const dateHtml = session.startat
            ? `<span class="capab-catalogue__session-date small text-muted">${escapeHtml(session.startat)}</span>`
            : '';
        const titleHtml = session.title
            ? `<span class="capab-catalogue__session-title">${escapeHtml(session.title)}</span>`
            : '';

        const radioId = `ckls-session-${courseId}-${session.id}`;
        const checkedAttr = checked ? ' checked' : '';

        return `<li class="list-group-item capab-catalogue__session-row d-flex">
            <input type="radio" class="form-check-input flex-shrink-0 mt-0 local-ckls-picker-session-radio"
                name="${escapeAttr(inputName)}"
                id="${escapeAttr(radioId)}"
                value="${escapeHtml(String(session.id))}"
                data-course-id="${escapeHtml(String(courseId))}"${checkedAttr}>
            <label class="capab-catalogue__session-label flex-grow-1 min-w-0 mb-0" for="${escapeAttr(radioId)}">
                ${titleHtml}
            </label>
            <div class="capab-catalogue__session-meta">
                ${statusBadge}
                ${dateHtml}
            </div>
        </li>`;
    };

    const renderPickerCourseCard = (course, options = {}) => {
        const {
            expanded = false,
            selectedSessionId = '',
            strings = {},
            idPrefix = 'ckls-picker-course',
        } = options;

        const collapseId = `${idPrefix}-${course.id}`;
        const typeclass = course.typeclass || 'unknown';
        const chevron = expanded ? '&#9660;' : '&#9654;';
        const selectedClass = selectedSessionId && (course.sessions || []).some(
            (s) => String(s.id) === String(selectedSessionId)
        ) ? ' local-ckls-picker-course-card--selected' : '';

        let sessionsHtml = '';
        (course.sessions || []).forEach((session) => {
            sessionsHtml += renderLinkSessionRow(session, {
                checked: String(session.id) === String(selectedSessionId),
                inputName: `ckls-picker-session-${course.id}`,
                courseId: course.id,
            });
        });

        const chooseSessionLabel = strings.chooseSession || '';
        const sessionMeta = renderPickerCourseMeta(course, strings);

        return `<div class="capab-catalogue__course-card card mb-3 local-ckls-card--type-${escapeHtml(typeclass)}
            local-ckls-picker-course-card${selectedClass}"
            data-course-id="${course.id}" data-region="ckls-picker-course-card">
            <button type="button"
                class="capab-catalogue__course-card-toggle btn btn-link text-decoration-none text-body w-100 text-start p-0"
                data-action="toggle-course" data-course-id="${course.id}" data-target="${collapseId}"
                aria-expanded="${expanded ? 'true' : 'false'}">
                <div class="card-body px-4 py-4">
                    <div class="d-flex gap-3 align-items-start">
                        <div class="flex-grow-1 min-w-0">
                            ${renderCourseIdentity(course, {lines: 2, includeMeta: false})}
                            ${sessionMeta}
                        </div>
                        <span class="capab-catalogue__chevron text-muted flex-shrink-0 mt-1" aria-hidden="true">${chevron}</span>
                    </div>
                </div>
            </button>
            <div id="${collapseId}"
                class="capab-catalogue__course-collapse local-ckls-picker-course-collapse ${expanded ? '' : 'd-none'}">
                <div class="capab-catalogue__course-body border-top px-4 py-4">
                    <p class="small text-muted mb-3">${escapeHtml(chooseSessionLabel)}</p>
                    <ul class="list-group list-group-flush capab-catalogue__sessions mb-0" role="radiogroup"
                        aria-label="${escapeAttr(course.title || '')}">${sessionsHtml}</ul>
                </div>
            </div>
        </div>`;
    };

    const formatSessionSummary = (session) => {
        const parts = [];
        if (session.status) {
            parts.push(session.status);
        }
        if (session.startat) {
            parts.push(session.startat);
        }
        return parts.join(' · ');
    };

    const renderLinkedSummary = (linked, strings = {}) => {
        if (!linked || !linked.course || !linked.session) {
            return '';
        }

        const heading = strings.linkedTrainingSummary || '';
        const sessionLabel = strings.sessionLabel || '';
        const sessionSummary = formatSessionSummary(linked.session);
        const warning = !linked.published && linked.unavailablereason
            ? `<div class="alert alert-warning mt-2 mb-0 py-2 small" role="alert">${escapeHtml(linked.unavailablereason)}</div>`
            : '';

        return `<div class="local-ckls-linked-summary card border mb-3" data-region="ckls-linked-summary-card">
            <div class="card-body px-4 py-4">
                <h4 class="h6 text-muted mb-3">${escapeHtml(heading)}</h4>
                ${renderCourseIdentity(linked.course, {lines: 1})}
                <p class="small text-muted mb-0 mt-2">
                    <span class="fw-semibold">${escapeHtml(sessionLabel)}:</span>
                    ${escapeHtml(sessionSummary || linked.session.title || '')}
                </p>
                ${warning}
            </div>
        </div>`;
    };

    return {
        escapeHtml,
        escapeAttr,
        renderCourseIdentity,
        renderSessionCount,
        renderLinkSessionRow,
        renderPickerCourseCard,
        renderLinkedSummary,
        formatSessionSummary,
    };
});

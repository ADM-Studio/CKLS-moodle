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
 * Template contexts and renderers for the course and session cards of the CKLS picker interfaces.
 *
 * @module     local_ckls/catalogue_cards
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/templates'], function(Templates) {
    const joinMeta = (parts) => parts.filter(Boolean).join(' · ');

    /**
     * Context for local_ckls/card_identity.
     *
     * @param {object} card Card fields returned by the web services
     * @param {object} options
     * @returns {object}
     */
    const identityContext = (card, options = {}) => {
        const {includeMeta = true, lines1 = false, compact = false, lazy = false} = options;
        return {
            title: card.title || '',
            hasimage: !!card.hasimage,
            pictureurl: card.pictureurl || '',
            lazy,
            metatext: includeMeta ? joinMeta([card.typelabel, card.duration, card.referencecode || card.code]) : '',
            descriptionexcerpt: card.descriptionexcerpt || '',
            descriptionfull: card.descriptionfull || '',
            lines1,
            compact,
        };
    };

    const sessionCountLabel = (count, strings = {}) => {
        const n = parseInt(count, 10) || 0;
        if (n === 1) {
            return strings.sessionCountOne || '';
        }
        return (strings.sessionCountMany || '').replace('{$a}', String(n));
    };

    /**
     * Context for local_ckls/picker_course_card.
     *
     * @param {object} course Course with its sessions
     * @param {object} options expanded, selectedSessionId, strings, idPrefix
     * @returns {object}
     */
    const pickerCourseContext = (course, options = {}) => {
        const {
            expanded = false,
            selectedSessionId = '',
            strings = {},
            idPrefix = 'ckls-picker-course',
        } = options;
        const selected = String(selectedSessionId);
        const sessions = course.sessions || [];

        return Object.assign(identityContext(course, {includeMeta: false}), {
            id: course.id,
            collapseid: `${idPrefix}-${course.id}`,
            typeclass: course.typeclass || 'unknown',
            expanded: !!expanded,
            selected: !!selectedSessionId && sessions.some((s) => String(s.id) === selected),
            sessionmeta: joinMeta([
                course.typelabel,
                course.duration,
                course.referencecode,
                sessionCountLabel(sessions.length, strings),
            ]),
            choosesessionlabel: strings.chooseSession || '',
            sessions: sessions.map((session) => ({
                id: session.id,
                courseid: course.id,
                radioid: `ckls-session-${course.id}-${session.id}`,
                inputname: `ckls-picker-session-${course.id}`,
                checked: String(session.id) === selected,
                title: session.title || '',
                status: session.status || '',
                startat: session.startat || '',
            })),
        });
    };

    const formatSessionSummary = (session) => joinMeta([session.status, session.startat]);

    /**
     * Context for local_ckls/linked_summary.
     *
     * @param {object} linked Result of local_ckls_get_linked_session
     * @param {object} strings linkedTrainingSummary, sessionLabel
     * @returns {object}
     */
    const linkedSummaryContext = (linked, strings = {}) => ({
        heading: strings.linkedTrainingSummary || '',
        course: identityContext(linked.course, {lines1: true}),
        sessionlabel: strings.sessionLabel || '',
        sessionsummary: formatSessionSummary(linked.session) || linked.session.title || '',
        warning: !linked.published && linked.unavailablereason ? linked.unavailablereason : '',
    });

    /**
     * Render a template into a container, ignoring results of renders started earlier on the same container.
     *
     * @param {HTMLElement} container
     * @param {string} template
     * @param {object} context
     * @returns {Promise}
     */
    const renderInto = (container, template, context) => {
        const seq = (container._cklsRenderSeq || 0) + 1;
        container._cklsRenderSeq = seq;
        return Templates.renderForPromise(template, context).then(({html, js}) => {
            if (container._cklsRenderSeq === seq) {
                Templates.replaceNodeContents(container, html, js);
            }
            return container;
        });
    };

    /**
     * Empty a container and cancel pending renders into it.
     *
     * @param {HTMLElement} container
     */
    const clear = (container) => {
        container._cklsRenderSeq = (container._cklsRenderSeq || 0) + 1;
        container.replaceChildren();
    };

    const renderPickerCourses = (container, courses, options = {}) => {
        if (!courses.length) {
            clear(container);
            return Promise.resolve(container);
        }
        return renderInto(container, 'local_ckls/picker_course_list', {
            courses: courses.map((course) => pickerCourseContext(course, Object.assign({}, options, {
                expanded: String(options.expandedCourseId) === String(course.id),
            }))),
        });
    };

    const renderLinkedSummary = (container, linked, strings = {}) => {
        if (!linked || !linked.course || !linked.session) {
            return Promise.resolve(container);
        }
        return renderInto(container, 'local_ckls/linked_summary', linkedSummaryContext(linked, strings));
    };

    return {
        identityContext,
        sessionCountLabel,
        pickerCourseContext,
        linkedSummaryContext,
        formatSessionSummary,
        renderInto,
        clear,
        renderPickerCourses,
        renderLinkedSummary,
    };
});

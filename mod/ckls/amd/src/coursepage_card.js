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
 * Load the training card for a CKLS activity on the course page.
 *
 * @module     mod_ckls/coursepage_card
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/config', 'core/templates'], function(cfg, Templates) {
    const injectCard = async(cmid) => {
        const activity = document.querySelector(`li.activity[data-id="${cmid}"]`);
        if (!activity || !activity.classList.contains('modtype_ckls')) {
            return;
        }

        if (activity.querySelector('.local-ckls-card')) {
            activity.classList.add('local-ckls-coursepage-inline');
            activity.setAttribute('data-ckls-inline', '1');
            return;
        }

        const grid = activity.querySelector('.activity-grid');
        if (!grid) {
            return;
        }

        let altcontent = activity.querySelector('.activity-altcontent');
        try {
            const response = await fetch(`${cfg.wwwroot}/mod/ckls/coursecard.php?cmid=${cmid}`, {
                credentials: 'same-origin',
            });
            if (!response.ok) {
                return;
            }
            const html = await response.text();
            if (!html.trim()) {
                return;
            }
            if (!altcontent) {
                altcontent = document.createElement('div');
                altcontent.className = 'activity-altcontent';
                grid.appendChild(altcontent);
            }
            Templates.replaceNodeContents(altcontent, html, '');
            activity.classList.add('local-ckls-coursepage-inline');
            activity.setAttribute('data-ckls-inline', '1');
        } catch (e) {
            // Fallback only; server-side render may already have succeeded.
        }
    };

    return {
        init: (cmid) => {
            injectCard(cmid);
        },
    };
});

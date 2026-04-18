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
 * Lazily hydrates filter_checklist placeholders when they enter the viewport.
 *
 * @module     filter_checklist/lazy_loader
 * @copyright  2026 Andrew Rowatt
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Templates from 'core/templates';
import {get_string as getString} from 'core/str';

const SELECTOR = '.filter-checklist-placeholder:not([data-filter-checklist-loaded])';

let observer = null;

// Fetches and renders the checklist fragment for a single placeholder.
const loadOne = (el) => {
    el.dataset.filterChecklistLoaded = '1';
    const cmid = parseInt(el.dataset.filterChecklistCmid, 10);
    const contextid = parseInt(el.dataset.filterChecklistContextid, 10);

    Fragment.loadFragment('filter_checklist', 'checklist', contextid, {cmid: cmid})
        .done((html, js) => {
            Templates.replaceNodeContents(el, html, js);
        })
        .fail(() => {
            renderError(el);
        });
};

// Replaces the placeholder contents with an error message and a retry button.
const renderError = async (el) => {
    const [errorMessage, retryLabel] = await Promise.all([
        getString('loaderror', 'filter_checklist'),
        getString('retry', 'filter_checklist'),
    ]);
    el.innerHTML = '';
    el.removeAttribute('aria-busy');

    const message = document.createElement('div');
    message.className = 'filter-checklist-error';
    message.textContent = errorMessage;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-secondary filter-checklist-retry';
    button.textContent = retryLabel;
    button.addEventListener('click', () => {
        delete el.dataset.filterChecklistLoaded;
        el.setAttribute('aria-busy', 'true');
        el.innerHTML = '';
        loadOne(el);
    });

    el.appendChild(message);
    el.appendChild(button);
};

// IntersectionObserver callback: loads each placeholder once it scrolls into view.
const handleIntersection = (entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            observer.unobserve(entry.target);
            loadOne(entry.target);
        }
    });
};

// Entry point: observes placeholders on the page, or eagerly loads them if IntersectionObserver is unavailable.
export const init = () => {
    const placeholders = document.querySelectorAll(SELECTOR);
    if (!placeholders.length) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        placeholders.forEach(loadOne);
        return;
    }

    if (!observer) {
        observer = new IntersectionObserver(handleIntersection, {rootMargin: '200px'});
    }
    placeholders.forEach((el) => observer.observe(el));
};

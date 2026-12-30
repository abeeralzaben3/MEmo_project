import { revealSession } from './session-rating.js';
import '../css/child-progress.css';

const progress = document.querySelector('[data-child-progress]');

if (progress) {
    const content = progress.querySelector('[data-progress-content]');
    const status = progress.querySelector('[data-progress-status]');
    let pending;

    async function loadDate(url, updateHistory, focusLabel) {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        content.setAttribute('aria-busy', 'true');
        status.textContent = 'Updating progress…';

        try {
            const response = await fetch(url, {
                signal: request.signal,
                headers: { 'X-Memo-Progress': 'fragment' },
            });
            if (response.redirected) {
                location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error('Progress could not be loaded.');
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!fragment.querySelector('.progress-summary') || !fragment.querySelector('.progress-main-grid')) {
                throw new Error('Invalid progress response.');
            }
            if (request.signal.aborted) return;
            content.replaceChildren(...fragment.body.childNodes);
            revealSession();
            if (updateHistory) history.pushState(null, '', url);
            if (focusLabel) {
                const links = [...content.querySelectorAll('[data-progress-navigation] a')];
                const same = links.find((link) => link.getAttribute('aria-label') === focusLabel);
                (same ?? content.querySelector('[aria-current="date"]'))?.focus({ preventScroll: true });
            }
            status.textContent = `Showing progress for ${content.querySelector('.progress-date').textContent}.`;
        } catch (error) {
            if (error.name === 'AbortError') return;
            status.textContent = 'Could not update progress. Choose a date to try again.';
            if (!updateHistory) location.reload();
        } finally {
            if (pending === request) content.removeAttribute('aria-busy');
        }
    }

    content.addEventListener('click', (event) => {
        if (event.target.closest('[data-evaluation-open]')) {
            content.querySelector('#session-evaluations').showModal();
            return;
        }
        const link = event.target.closest('[data-progress-navigation] a');
        if (!link || event.defaultPrevented || event.button !== 0
            || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;

        event.preventDefault();
        loadDate(link.href, true, link.closest('.progress-calendar-heading') ? link.getAttribute('aria-label') ?? 'today' : 'date');
    });

    window.addEventListener('popstate', () => loadDate(location.href, false));
}

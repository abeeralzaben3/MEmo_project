let pending;
let refreshTimer;

function scheduleRefresh() {
    clearTimeout(refreshTimer);
    const card = document.querySelector('#schedule[data-refresh-at]');
    if (!card) return;
    const wait = (Number(card.dataset.refreshAt) - Number(card.dataset.serverTime) + 1) * 1000;
    refreshTimer = setTimeout(refreshSession, Math.min(2147483647, Math.max(1500, wait)));
}

async function refreshSession() {
    if (pending) {
        refreshTimer = setTimeout(refreshSession, 5000);
        return;
    }
    const card = document.querySelector('#schedule');
    try {
        const response = await fetch(location.href, {cache:'no-store'});
        if (response.redirected || !response.ok) throw new Error();
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (!card.isConnected) return;
        if (!page.querySelector('#schedule')) throw new Error();
        const oldForm = document.querySelector('[data-session-handoff]');
        const newForm = page.querySelector('[data-session-handoff]');
        if (oldForm && !newForm) oldForm.remove();
        if (oldForm && newForm) oldForm.replaceWith(newForm);
        if (!oldForm && newForm) card.parentElement.before(newForm);
        document.querySelector('#schedule').replaceWith(page.querySelector('#schedule'));
        scheduleRefresh();
    } catch {
        refreshTimer = setTimeout(refreshSession, 30000);
    }
}
scheduleRefresh();
document.addEventListener('click', async event => {
    const link = event.target.closest('#schedule a.memo-child-action:not(.memo-child-primary), #schedule .memo-week a');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    pending?.abort();
    const controller = pending = new AbortController();
    const panel = document.querySelector('#schedule');
    const status = panel.querySelector('[data-calendar-status]');
    status.textContent = 'Loading schedule…';
    try {
        const response = await fetch(link.href, {signal:controller.signal, cache:'no-store'});
        if (!response.ok || response.redirected) throw new Error();
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (!page.querySelector('#schedule') || controller.signal.aborted) return;
        for (const selector of ['#schedule','#previous']) {
            document.querySelector(selector).replaceWith(page.querySelector(selector));
        }
        scheduleRefresh();
        history.replaceState(null, '', link.href.split('#')[0] + '#schedule');
        document.querySelector('#schedule [aria-current]')?.focus({preventScroll:true});
    } catch (error) {
        if (!controller.signal.aborted) status.textContent = 'Could not load this day. Select it to retry.';
    } finally {
        if (pending === controller) pending = null;
    }
});

let pending;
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
        for (const selector of ['#schedule','#previous','.session-next']) {
            document.querySelector(selector).replaceWith(page.querySelector(selector));
        }
        history.replaceState(null, '', link.href.split('#')[0] + '#schedule');
        document.querySelector('#schedule [aria-current]')?.focus({preventScroll:true});
    } catch (error) {
        if (!controller.signal.aborted) status.textContent = 'Could not load this day. Select it to retry.';
    }
});

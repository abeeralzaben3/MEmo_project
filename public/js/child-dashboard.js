const planner = document.querySelector('[data-planner]');
if (planner) {
    const results = planner.querySelector('[data-planner-results]');
    const status = planner.querySelector('[data-planner-status]');
    let pending;
    planner.addEventListener('click', async (event) => {
        const expand = event.target.closest('[data-expand-activities]');
        if (expand) {
            const target = document.getElementById(expand.getAttribute('aria-controls'));
            if (!target) return;
            const open = expand.getAttribute('aria-expanded') !== 'true';
            expand.setAttribute('aria-expanded', String(open));
            expand.textContent = open ? 'Hide' : 'View all';
            target.inert = !open;
            target.classList.toggle('is-open', open);
            return;
        }

        const day = event.target.closest('[data-planner-date]');
        if (!day) return;
        pending?.abort();
        if (day.getAttribute('aria-pressed') === 'true') {
            status.textContent = '';
            results.removeAttribute('aria-busy');
            return;
        }

        const request = new AbortController();
        pending = request;
        const url = new URL(planner.dataset.planner);
        url.searchParams.set('date', day.dataset.plannerDate);
        status.textContent = 'Loading activities…';
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error();
            const { html } = await response.json();
            if (request.signal.aborted) return;
            results.innerHTML = html;
            planner.querySelector('[aria-pressed="true"]').setAttribute('aria-pressed', 'false');
            day.setAttribute('aria-pressed', 'true');
            status.textContent = '';
        } catch {
            if (!request.signal.aborted) status.textContent = 'Could not load this day. Try again.';
        } finally {
            if (pending === request) results.removeAttribute('aria-busy');
        }
    });
}

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('.memo-interactive-card').forEach((card) => {
        card.addEventListener('click', () => card.classList.add('is-revealing'));
        card.addEventListener('animationend', () => card.classList.remove('is-revealing'));
    });
}


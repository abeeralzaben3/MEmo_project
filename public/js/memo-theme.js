(() => {
    'use strict';

    const workspace = document.querySelector('.memo-workspace');
    if (!workspace) return;
    const query = (selector) => workspace.querySelector(selector);

    workspace.classList.add('sp-enhanced');
    const navToggle = query('[data-nav-toggle]');
    const compact = query('[data-compact-nav]');
    if (compact) {
        const key = workspace.id === 'family-shell' ? 'memo.family.compact' : 'memo.specialist.compact';
        compact.checked = localStorage.getItem(key) === 'true';
        workspace.classList.toggle('is-compact', compact.checked);
        compact.addEventListener('change', () => {
            workspace.classList.toggle('is-compact', compact.checked);
            localStorage.setItem(key, String(compact.checked));
        });
        query('.specialist-backdrop').addEventListener('click', () => query('[data-nav-toggle]').click());
    }

    function toggleNavigation(open) {
        workspace.classList.toggle('sp-nav-open', open);
        navToggle.setAttribute('aria-expanded', String(open));
    }
    navToggle?.addEventListener('click', () => {
        const open = navToggle.getAttribute('aria-expanded') === 'false';
        toggleNavigation(open);
        if (open) query('#sp-sidebar nav a[aria-current]')?.focus();
    });

    const menus = [...workspace.querySelectorAll('[data-menu]')];
    workspace.addEventListener('click', (event) => {
        menus.filter((menu) => !menu.contains(event.target)).forEach((menu) => { menu.open = false; });
        const close = event.target.closest('[data-close]');
        if (close) close.closest('dialog').close();
        const opener = event.target.closest('[data-open-dialog]');
        if (opener) document.getElementById(opener.dataset.openDialog).showModal();
    });
    workspace.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || query('dialog[open]')) return;
        const menu = menus.find((item) => item.open);
        if (menu) {
            menu.open = false;
            menu.querySelector('summary').focus();
        } else if (navToggle?.getAttribute('aria-expanded') === 'true') {
            toggleNavigation(false);
            navToggle.focus();
        }
    });
    query('[data-open-on-load]')?.showModal();


    const search = query('[data-workspace-search]');
    search?.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        const results = [...workspace.querySelectorAll('[data-search-result]')];
        results.forEach((link) => { link.hidden = !link.textContent.toLowerCase().includes(term); });
        query('[data-search-empty]').hidden = results.some((link) => !link.hidden);
    });

    workspace.querySelectorAll('[data-workspace-logout]').forEach((logout) => logout.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = logout.querySelector('button');
        button.disabled = true;
        try {
            const response = await fetch(logout.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(logout),
            });
            if (!response.ok) throw new Error();
            window.location.assign(logout.dataset.redirect);
        } catch {
            logout.querySelector('[role="status"]').textContent = 'Could not sign out. Please try again.';
            button.disabled = false;
        }
    }));
})();

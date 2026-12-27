document.querySelectorAll('[data-navbar]').forEach((header) => {
    const toggle = header.querySelector('[data-nav-toggle]');
    const nav = document.getElementById(toggle.getAttribute('aria-controls'));
    const mobile = window.matchMedia('(max-width: 850px)');

    function setOpen(open) {
        nav.hidden = mobile.matches && !open;
        toggle.setAttribute('aria-expanded', String(open));
    }

    function syncLayout() {
        const focusedLink = nav.contains(document.activeElement);
        toggle.hidden = !mobile.matches;
        setOpen(false);
        if (mobile.matches && focusedLink) toggle.focus();
    }

    syncLayout();
    mobile.addEventListener('change', syncLayout);
    toggle.addEventListener('click', () => setOpen(nav.hidden));
    header.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });

    if (header.matches('.memo-header')) {
        const offset = () => document.body.style.setProperty('--memo-nav-offset', `${header.offsetHeight + 12}px`);
        offset();
        new ResizeObserver(offset).observe(header);
    } else if (!nav.querySelector('[aria-current="page"]')) {
        const sectionLinks = [...nav.querySelectorAll('a')].filter((link) => link.hash && link.pathname === location.pathname);
        const syncSection = () => sectionLinks.forEach((link) => {
            if (link.hash === location.hash) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
        syncSection();
        window.addEventListener('hashchange', syncSection);
    }

    nav.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (!mobile.matches || !link || !link.hash || link.pathname !== location.pathname) return;
        setOpen(false);
        if (header.matches('.memo-header')) {
            document.body.style.setProperty('--memo-nav-offset', `${header.offsetHeight + 12}px`);
        }
        toggle.focus({ preventScroll: true });
    });
});

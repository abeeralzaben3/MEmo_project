const navbar = document.querySelector('.child-navbar');
if (navbar) {
    const menus = [...navbar.querySelectorAll('.child-navbar-dropdown')];
    menus.forEach((menu) => menu.addEventListener('toggle', () => {
        if (menu.open) menus.filter((other) => other !== menu).forEach((other) => { other.open = false; });
    }));
    document.addEventListener('click', (event) => {
        menus.filter((menu) => !menu.contains(event.target)).forEach((menu) => { menu.open = false; });
        const panelLink = event.target.closest('.child-navbar-panel a');
        if (panelLink) panelLink.closest('details').open = false;
    });
    navbar.addEventListener('keydown', (event) => {
        const menu = event.target.closest('.child-navbar-dropdown[open]');
        if (event.key === 'Escape' && menu) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });

    const notifications = navbar.querySelector('[data-child-notifications]');
    const summary = notifications.querySelector('summary');
    const count = notifications.querySelector('[data-notification-count]');
    const list = notifications.querySelector('[data-notifications-list]');
    const status = notifications.querySelector('[data-notifications-status]');
    let busy = false;

    function render({ unread_count: unreadCount, notifications: items }) {
        count.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
        count.hidden = unreadCount === 0;
        summary.setAttribute('aria-label', unreadCount ? `Notifications, ${unreadCount} unread` : 'Notifications');
        status.textContent = items.length ? '' : 'No notifications yet.';
        list.replaceChildren(...items.map((item) => {
            const row = document.createElement('li');
            const title = document.createElement('strong');
            title.textContent = item.title;
            const message = document.createElement('p');
            message.textContent = item.message;
            row.append(title, message);
            if (!item.is_read) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = 'Mark as read';
                button.dataset.notificationId = item.id;
                row.append(button);
            }
            return row;
        }));
    }

    async function refresh(notificationId) {
        if (busy) return;
        busy = true;
        const url = new URL(notificationId ? notifications.dataset.notificationRead : notifications.dataset.childNotifications);
        if (notificationId) url.pathname = url.pathname.replace(/0$/, notificationId);
        try {
            const response = await fetch(url, {
                method: notificationId ? 'PATCH' : 'GET',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': notifications.dataset.csrf },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (notificationId || !list.contains(document.activeElement)) render(data);
            if (notificationId && notifications.open) summary.focus();
        } catch {
            if (notifications.open) status.textContent = 'Could not load notifications. Try again.';
        } finally {
            busy = false;
        }
    }

    notifications.addEventListener('toggle', () => { if (notifications.open) refresh(); });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-notification-id]');
        if (button) refresh(button.dataset.notificationId);
    });
    refresh();
    window.setInterval(() => { if (!document.hidden && !notifications.open) refresh(); }, 30000);

    const logout = navbar.querySelector('[data-child-logout]');
    logout?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = logout.querySelector('button');
        button.disabled = true;
        try {
            const response = await fetch(logout.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(logout) });
            if (!response.ok) throw new Error();
            location.assign(logout.dataset.redirect);
        } catch {
            logout.querySelector('[role="status"]').textContent = 'Could not sign out. Try again.';
            button.disabled = false;
        }
    });
}


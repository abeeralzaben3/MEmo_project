(() => {
    'use strict';

    const workspace = document.querySelector('.memo-specialist');
    if (!workspace) return;
    const query = (selector) => workspace.querySelector(selector);
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const directory = query('[data-message-workspace]');
    if (directory) {
        const search = directory.querySelector('[data-chat-search]');
        const groups = [...directory.querySelectorAll('[data-chat-group]')];
        const empty = directory.querySelector('[data-chat-no-matches]');
        const normalize = (value) => value.normalize('NFKD').replace(/\p{M}/gu, '').toLocaleLowerCase().trim();

        function filterContacts() {
            const words = normalize(search.value).split(/\s+/).filter(Boolean);
            groups.forEach((group) => {
                const contacts = [...group.querySelectorAll('[data-chat-contact]')];
                contacts.forEach((contact) => {
                    const name = normalize(contact.dataset.contactName);
                    contact.hidden = !words.every((word) => name.includes(word));
                });
                group.hidden = contacts.every((contact) => contact.hidden);
            });
            empty.hidden = words.length === 0 || groups.some((group) => !group.hidden);
        }

        search.addEventListener('input', filterContacts);
        directory.querySelector('[data-new-chat]')?.addEventListener('click', () => {
            search.value = '';
            filterContacts();
            (directory.querySelector('[data-chat-group="linked"] [data-chat-contact]') ?? search).focus();
        });
    }

    const search = query('[data-specialist-search]');
    if (search) {
        const input = search.querySelector('input');
        const panel = search.querySelector('#sp-search-results');
        const links = [...panel.querySelectorAll('a')];
        const empty = panel.querySelector('[data-specialist-search-empty]');

        function showResults() {
            const term = input.value.trim().toLowerCase();
            links.forEach((link) => { link.hidden = !link.textContent.toLowerCase().includes(term); });
            empty.hidden = links.some((link) => !link.hidden);
            panel.hidden = false;
        }

        input.addEventListener('focus', showResults);
        input.addEventListener('input', showResults);
        input.addEventListener('click', showResults);
        search.addEventListener('focusout', (event) => {
            if (!search.contains(event.relatedTarget)) panel.hidden = true;
        });
        search.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.hidden) {
                event.stopPropagation();
                input.focus();
                panel.hidden = true;
            } else if (event.target === input && event.key === 'ArrowDown') {
                event.preventDefault();
                showResults();
                links.find((link) => !link.hidden)?.focus();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (!(event.metaKey || event.ctrlKey) || event.key.toLowerCase() !== 'k' || query('dialog[open]')) return;
            event.preventDefault();
            input.focus();
            showResults();
        });
    }

    async function request(url, method = 'GET', data) {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: data ? JSON.stringify(data) : undefined,
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            const messages = Object.values(result.errors ?? {}).flat();
            throw new Error(messages.join(' ') || result.message || 'The request could not be completed.');
        }
        return result;
    }

    const profile = query('[data-child-profile]');
    if (profile) {
        const tabs = [...profile.querySelectorAll('[role="tab"]')];
        function selectTab(index) {
            tabs.forEach((tab, position) => {
                const active = index === position;
                tab.setAttribute('aria-selected', String(active));
                tab.tabIndex = active ? 0 : -1;
                document.getElementById(tab.getAttribute('aria-controls')).hidden = !active;
            });
        }
        const tab = new URLSearchParams(location.search).get('tab');
        const names = ['goals', 'activities', 'results', 'progress'];
        if (names.includes(tab)) selectTab(names.indexOf(tab));
        profile.querySelectorAll('[data-show-results]').forEach(button => button.addEventListener('click', () => {
            selectTab(2);
            document.getElementById(button.dataset.showResults)?.focus();
        }));
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => selectTab(index));
            tab.addEventListener('keydown', (event) => {
                const next = { ArrowRight: (index + 1) % tabs.length, ArrowLeft: (index + tabs.length - 1) % tabs.length, Home: 0, End: tabs.length - 1 }[event.key];
                if (!Number.isInteger(next)) return;
                event.preventDefault();
                selectTab(next);
                tabs[next].focus();
            });
        });
    }

    workspace.querySelectorAll('[data-api-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = form.querySelector('[type="submit"]');
            const status = form.querySelector('[data-form-status]');
            if (!submit || submit.disabled) return;
            submit.disabled = true;
            status.hidden = true;
            try {
                const fields = new FormData(form);
                const data = Object.fromEntries(fields);

                const result = await request(form.action, form.dataset.method || 'POST', data);
                if (form.dataset.successUrl) {
                    const destination = new URL(form.dataset.successUrl, location.href);
                    if ('openSavedReport' in form.dataset) destination.searchParams.set('report', result.id);
                    location.assign(destination.href);
                } else if ('stay' in form.dataset) {
                    status.textContent = form.dataset.successMessage;
                    status.hidden = false;
                } else {
                    const url = new URL(location.href);
                    url.searchParams.delete('new');
                    url.searchParams.delete('activity');
                    url.searchParams.delete('external_activity');
                    location.replace(url.href);
                }
            } catch (error) {
                status.textContent = error.message;
                status.hidden = false;
            } finally {
                submit.disabled = false;
            }
        });
    });

    query('[data-next-activity]')?.addEventListener('click', () => {
        const activity = query('[data-room-result]').elements.assignment_id;
        activity.selectedIndex = (activity.selectedIndex + 1) % activity.options.length;
        activity.focus();
    });

    const notifications = query('[data-notifications]');
    async function loadNotifications() {
        try {
            const { unread_count, notifications: items } = await request(notifications.dataset.endpoint);
            const count = query('[data-unread]');
            count.textContent = unread_count;
            count.hidden = unread_count === 0;
            query('[data-notification-button]').setAttribute('aria-label', 'Notifications, ' + unread_count + ' unread');
            notifications.replaceChildren();
            if (!items.length) notifications.textContent = 'No notifications.';
            for (const item of items) {
                const row = document.createElement('div');
                const text = document.createElement(item.url ? 'a' : 'p');
                text.textContent = item.message;
                if (item.url) text.href = item.url;
                row.append(text);
                if (!item.is_read) {
                    const read = document.createElement('button');
                    read.type = 'button';
                    read.textContent = 'Mark as read';
                    read.className = 'sp-button';
                    async function markRead(event) {
                        event.preventDefault();
                        const openAssignment = event.currentTarget === text;
                        read.disabled = true;
                        try {
                            await request(item.read_url, 'PATCH');
                            if (openAssignment) location.assign(item.url);
                            else await loadNotifications();
                        } catch {
                            read.disabled = false;
                            read.textContent = 'Try marking as read again';
                        }
                    }
                    read.addEventListener('click', markRead);
                    if (item.url) text.addEventListener('click', markRead);
                    row.append(read);
                }
                notifications.append(row);
            }
        } catch {
            notifications.textContent = 'Notifications could not be loaded.';
        }
    }
    if (notifications) {
        loadNotifications();
        notifications.closest('details')?.addEventListener('toggle', (event) => {
            if (event.currentTarget.open) loadNotifications();
        });
    }
})();

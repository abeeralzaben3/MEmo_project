(() => {
    'use strict';

    const normalize = (value) => value.normalize('NFKD').replace(/\p{M}/gu, '').toLocaleLowerCase().trim();
    const bookingButtons = [...document.querySelectorAll('[data-family-booking] button[type="submit"]')];
    bookingButtons.forEach((button) => {
        button.form.addEventListener('submit', (event) => {
            if (button.disabled) {
                event.preventDefault();
                return;
            }
            button.dataset.originalLabel = button.textContent;
            button.textContent = 'Sending…';
            button.disabled = true;
        });
    });
    window.addEventListener('pageshow', () => {
        bookingButtons.forEach((button) => {
            if (!button.dataset.originalLabel) return;
            button.textContent = button.dataset.originalLabel;
            button.disabled = false;
        });
    });
    const globalSearch = document.querySelector('[data-family-global-search]');
    if (globalSearch) {
        const field = globalSearch.querySelector('input');
        const panel = globalSearch.querySelector('#family-search-results');
        const pages = [...panel.querySelectorAll('[data-search-result]')];
        const directory = panel.querySelector('[data-search-specialists]');
        const directoryUrl = new URL(directory.href);

        function showResults() {
            const term = normalize(field.value);
            pages.forEach((page) => { page.hidden = !normalize(page.textContent).includes(term); });
            directoryUrl.searchParams.set('q', field.value.trim());
            directory.href = directoryUrl.href;
            directory.hidden = !term;
            panel.hidden = false;
        }

        field.addEventListener('focus', showResults);
        field.addEventListener('input', showResults);
        field.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                panel.querySelector('a:not([hidden])')?.focus();
            } else if (event.key === 'Enter' && !directory.hidden) {
                directory.click();
            }
        });
        globalSearch.addEventListener('focusout', (event) => {
            if (!globalSearch.contains(event.relatedTarget)) panel.hidden = true;
        });
        globalSearch.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                field.focus();
                panel.hidden = true;
            }
        });
        document.addEventListener('keydown', (event) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k' && !document.querySelector('dialog[open]')) {
                event.preventDefault();
                field.focus();
                showResults();
            }
        });
    }

    const workspace = document.querySelector('[data-family-messages]');
    if (!workspace) return;

    const search = workspace.querySelector('[data-family-chat-search]');
    const list = workspace.querySelector('[data-family-chat-contacts]');
    const empty = workspace.querySelector('[data-family-chat-empty]');
    const times = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    let contacts = [];

    function filterContacts() {
        const words = normalize(search.value).split(/\s+/).filter(Boolean);
        contacts.forEach((contact) => {
            const name = normalize(contact.dataset.peerName + ' ' + contact.dataset.childName);
            contact.hidden = !words.every((word) => name.includes(word));
        });
        empty.hidden = !contacts.length || contacts.some((contact) => !contact.hidden);
    }

    async function lastMessage(contact) {
        try {
            const response = await fetch(contact.dataset.historyUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const { data } = await response.json();
            const message = data[0];
            const preview = contact.querySelector('[data-chat-preview]');
            const time = contact.querySelector('[data-chat-last-time]');
            if (!message) {
                if (!time.dateTime) preview.textContent = 'Start a conversation';
                return;
            }
            if (Date.parse(time.dateTime) > Date.parse(message.sent_at)) return;
            preview.textContent = message.message_content.replace(/\s+/g, ' ');
            time.dateTime = message.sent_at;
            time.textContent = times.format(new Date(message.sent_at));
            time.hidden = false;
        } catch {
            // The conversation link still works when a preview is unavailable.
        }
    }

    async function loadDirectory() {
        if (workspace.dataset.directoryUrl) {
            try {
                const response = await fetch(workspace.dataset.directoryUrl);
                if (!response.ok) return;
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const source = page.querySelector('[data-family-chat-contacts]');
                if (source) list.replaceChildren(...source.children);
            } catch {
                return;
            }
        }

        contacts = [...list.querySelectorAll('[data-chat-contact]')];
        const active = contacts.find(({ dataset }) => dataset.child === workspace.dataset.currentChild
            && dataset.recipient === workspace.dataset.currentRecipient);
        if (active) {
            active.setAttribute('aria-current', 'page');
            workspace.querySelector('[data-family-peer-name]').textContent = active.dataset.peerName;
            workspace.querySelector('[data-family-peer-avatar]').textContent = [...active.dataset.peerName][0];
            workspace.querySelector('[data-family-child-context]').textContent = active.dataset.childName + ' · Age ' + active.dataset.childAge;
            workspace.querySelector('[data-chat]').dataset.peer = active.dataset.peerName;
            workspace.querySelectorAll('[data-chat-history] [data-message-id]:not(.sp-sent) > strong')
                .forEach((sender) => { sender.textContent = active.dataset.peerName; });
        }
        filterContacts();

        for (let offset = 0; offset < contacts.length; offset += 4) {
            await Promise.all(contacts.slice(offset, offset + 4).map(lastMessage));
        }
        const lastTime = (contact) => Date.parse(contact.querySelector('time').dateTime) || 0;
        contacts.sort((left, right) => lastTime(right) - lastTime(left));
        contacts.forEach((contact) => list.append(contact));
    }

    search.addEventListener('input', filterContacts);
    loadDirectory();
})();

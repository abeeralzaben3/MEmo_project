document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-session-handoff]');
    if (!form || form.dataset.submitting === 'true') return;

    event.preventDefault();
    form.dataset.submitting = 'true';
    const submitter = event.submitter;
    const submitterName = submitter?.name;
    const submitterValue = submitter?.value;
    const buttons = [...form.querySelectorAll('button[type="submit"], button:not([type])')];
    buttons.forEach((button) => { button.disabled = true; });

    const matchingForm = (documentPage) => [...documentPage.querySelectorAll('form[data-session-handoff]')]
        .find((candidate) => {
            const current = new URL(candidate.action, location.href);
            const target = new URL(form.action, location.href);
            return current.pathname === target.pathname;
        });

    const refreshToken = async () => {
        const response = await fetch(location.href, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'text/html' },
        });
        if (response.redirected) {
            location.assign(response.url);
            throw new Error('Your sign-in session changed.');
        }
        if (!response.ok) throw new Error('Could not refresh the sign-in session.');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const freshForm = matchingForm(page);
        const token = freshForm?.querySelector('input[name="_token"]')?.value;
        if (!token) throw new Error('This child handoff is no longer available. Refresh the page and try again.');
        return token;
    };

    const send = (token) => {
        const body = new FormData(form);
        if (submitterName) body.set(submitterName, submitterValue ?? '');
        body.set('_token', token);
        return fetch(form.action, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'text/html' },
        });
    };

    try {
        let response = await send(await refreshToken());
        if (response.status === 419) response = await send(await refreshToken());
        location.assign(response.url || form.action);
    } catch (error) {
        if (!error.message?.startsWith('Your sign-in session changed.')) {
            let status = form.querySelector('[data-handoff-status]');
            if (!status) {
                status = document.createElement('p');
                status.dataset.handoffStatus = '';
                status.setAttribute('role', 'status');
                form.append(status);
            }
            status.textContent = error.message || 'Could not switch to the child account. Refresh and try again.';
            form.dataset.submitting = 'false';
            buttons.forEach((button) => { button.disabled = false; });
        }
    }
});

const session = document.querySelector('[data-child-incoming-url]');
if (session) {
    const pill = document.querySelector('[data-child-call-pill]');
    const title = document.querySelector('[data-child-call-title]');
    const status = session.querySelector('[data-child-session-status]');
    const form = session.querySelector('[data-child-accept]');
    const buttons = [pill.querySelector('[data-child-join]'), form.querySelector('[type="submit"]')];
    let currentCall = null;
    let declinedId = null;
    let joining = false;
    let statusText = status.textContent.trim();

    function showCall(call) {
        const alert = document.querySelector('[data-session-alert]');
        alert.querySelector('[data-session-alert-dot]').hidden = !call;
        document.querySelector('[data-session-alert-link]').textContent = call ? 'Incoming session call' : 'Session alerts';
        currentCall = call;
        pill.hidden = form.hidden = !call;
        buttons.forEach((button) => { button.disabled = !call || joining; });
        if (call) {
            form.action = call.accept_url;
            title.textContent = `${call.caller} is calling!`;
        }
        const message = call ? title.textContent : statusText;
        if (status.textContent !== message) status.textContent = message;
    }

    async function refreshCall() {
        if (document.hidden || joining) return;
        try {
            const response = await fetch(session.dataset.childIncomingUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (joining) return;
            if (response.status === 401 || response.status === 403) {
                statusText = 'Sign in again to receive calls.';
                showCall(null);
                return;
            }
            if (!response.ok) return;
            const { call } = await response.json();
            if (!joining) showCall(call && call.id !== declinedId ? call : null);
        } catch {
            // Try again on the next poll.
        }
    }

    form.addEventListener('submit', (event) => {
        if (!currentCall || joining) {
            event.preventDefault();
            return;
        }
        joining = true;
        buttons.forEach((button) => { button.disabled = true; });
    });
    form.querySelector('[data-child-decline]').addEventListener('click', () => {
        if (!currentCall) return;
        declinedId = currentCall.id;
        statusText = 'Call dismissed.';
        showCall(null);
        session.setAttribute('tabindex', '-1');
        session.focus();
    });

    async function poll() {
        await refreshCall();
        window.setTimeout(poll, 3000);
    }
    poll();
}

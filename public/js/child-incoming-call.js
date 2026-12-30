(() => {
    const dialog = document.querySelector('[data-incoming-call]');
    if (!dialog) return;
    const form = dialog.querySelector('form');
    const accept = form.querySelector('[type=submit]');
    const toggle = document.querySelector('[data-enable-call-sound]');
    const key = 'memo.child.' + dialog.dataset.account;
    const soundKey = key + '.sound';
    const dismissedKey = key + '.dismissed';
    function read(name) {
        try { return localStorage.getItem(name); } catch { return null; }
    }
    function save(name, value) {
        try { localStorage.setItem(name, value); } catch { /* Keep page state in private mode. */ }
    }

    let enabled = read(soundKey) === 'on';
    let dismissed = read(dismissedKey);
    let audio, current, timer, expiry;
    let joining = false;
    function ring() {
        if (!enabled || audio?.state !== 'running' || document.hidden) return;
        const tone = audio.createOscillator();
        const gain = audio.createGain();
        const start = audio.currentTime;
        tone.frequency.value = 520;
        gain.gain.setValueAtTime(0, start);
        gain.gain.linearRampToValueAtTime(0.12, start + 0.04);
        gain.gain.linearRampToValueAtTime(0, start + 0.38);
        tone.connect(gain).connect(audio.destination);
        tone.start(start);
        tone.stop(start + 0.4);
    }
    function updateToggle() {
        if (!toggle) return;
        toggle.setAttribute('aria-pressed', String(enabled));
        toggle.querySelector('span').textContent = enabled ? 'Call sound on' : 'Call sound off';
    }
    async function unlock() {
        if (!enabled || !window.AudioContext || audio?.state === 'running') return;
        audio ??= new AudioContext();
        await audio.resume();
    }
    if (window.AudioContext) {
        if (toggle) {
            toggle.hidden = false;
            updateToggle();
            toggle.addEventListener('click', async () => {
                enabled = !enabled;
                updateToggle();
                save(soundKey, enabled ? 'on' : 'off');
                if (enabled) {
                    try { await unlock(); ring(); }
                    catch { enabled = false; save(soundKey, 'off'); updateToggle(); }
                }
            });
        }
        // Browsers may require a fresh gesture after navigating to another page.
        for (const type of ['pointerdown', 'keydown']) {
            document.addEventListener(type, () => unlock().catch(() => {}), {passive:true});
        }
    }

    function clearCall() {
        clearTimeout(expiry);
        current = null;
        accept.disabled = true;
        if (dialog.open) dialog.close();
    }
    function dismiss() {
        if (current) {
            dismissed = current;
            save(dismissedKey, current);
        }
        clearCall();
    }
    dialog.querySelector('[data-dismiss-call]').addEventListener('click', dismiss);
    dialog.addEventListener('cancel', dismiss);
    window.addEventListener('storage', event => {
        if (event.key === soundKey) {
            enabled = event.newValue === 'on';
            updateToggle();
        } else if (event.key === dismissedKey) {
            dismissed = event.newValue;
            if (dismissed === current) clearCall();
        }
    });
    form.addEventListener('submit', event => {
        if (!current || joining) return event.preventDefault();
        joining = true;
        accept.disabled = true;
    });

    let controller;
    async function poll() {
        clearTimeout(timer);
        controller?.abort();
        if (joining || document.hidden) return;
        const request = controller = new AbortController();
        const timeout = setTimeout(() => request.abort(), 8000);
        try {
            const response = await fetch(dialog.dataset.incomingCall, {
                headers: {Accept:'application/json'}, cache:'no-store', signal:request.signal,
            });
            if ([401,403].includes(response.status)) return clearCall();
            if (!response.ok) return;
            const {call} = await response.json();
            if (request !== controller || joining || document.hidden) return;
            const id = call && call.id + ':' + call.expires_at;
            if (!call || id === dismissed) return clearCall();
            const remaining = call.expires_at * 1000 - (Date.parse(response.headers.get('date')) || Date.now());
            if (remaining <= 0) return clearCall();
            if (current !== id) {
                current = id;
                form.action = call.accept_url;
                dialog.querySelector('[data-call-caller]').textContent = call.caller + ' is calling!';
                accept.disabled = false;
                if (!dialog.open) dialog.showModal();
                clearTimeout(expiry);
                expiry = setTimeout(clearCall, remaining);
            }
            ring();
        } catch { /* Retry on the next poll. */ }
        finally {
            clearTimeout(timeout);
            if (controller === request && !joining && !document.hidden) timer = setTimeout(poll, 3000);
        }
    }
    document.addEventListener('visibilitychange', poll);
    window.addEventListener('pageshow', event => {
        if (event.persisted) { joining = false; clearCall(); poll(); }
    });
    poll();
})();

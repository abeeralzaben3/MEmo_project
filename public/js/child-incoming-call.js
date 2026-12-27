(() => {
    const panel = document.querySelector('[data-incoming-call]');
    if (!panel) return;

    const form = panel.querySelector('form');
    const accept = form.querySelector('button');
    const caller = panel.querySelector('[data-call-caller]');
    const enableSound = document.querySelector('[data-enable-call-sound]');
    let audio;

    function playRing() {
        if (audio?.state !== 'running') return;
        const tone = audio.createOscillator();
        const volume = audio.createGain();
        const start = audio.currentTime;
        tone.frequency.value = 520;
        volume.gain.setValueAtTime(0, start);
        volume.gain.linearRampToValueAtTime(0.12, start + 0.04);
        volume.gain.linearRampToValueAtTime(0, start + 0.38);
        tone.connect(volume).connect(audio.destination);
        tone.start(start);
        tone.stop(start + 0.4);
    }

    if (window.AudioContext) {
        enableSound.hidden = false;
        enableSound.addEventListener('click', async () => {
            audio ??= new AudioContext();
            try {
                await audio.resume();
                enableSound.textContent = 'Call sound enabled';
                enableSound.disabled = true;
            } catch {
                enableSound.textContent = 'Retry enabling call sound';
            }
        });
    }

    async function checkCall() {
        try {
            const response = await fetch(panel.dataset.incomingCall, {
                headers: { Accept: 'application/json' },
                signal: AbortSignal.timeout(8000),
            });
            const call = response.ok ? (await response.json()).call : null;
            accept.disabled = !call;
            panel.hidden = !call;
            if (call) {
                form.action = call.accept_url;
                caller.textContent = call.caller;
                playRing();
            }
        } catch {
            accept.disabled = true;
            panel.hidden = true;
        } finally {
            setTimeout(checkCall, 3000);
        }
    }

    checkCall();
})();

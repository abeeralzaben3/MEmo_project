import { finalScore } from './game-score.js';

let stopCurrent;
const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

for (const panel of document.querySelectorAll('[data-reader]')) {
    const launch = panel.previousElementSibling;
    const start = panel.querySelector('[data-share-game]');
    const stop = panel.querySelector('[data-stop-reader]');
    const status = panel.querySelector('[data-reader-status]');
    const finish = panel.parentElement.querySelector('[data-finish-task]');
    const dialog = panel.closest('dialog');
    const supported = window.isSecureContext && navigator.mediaDevices?.getDisplayMedia;
    let stopThis;

    if (!supported) status.textContent = 'Tab sharing is unavailable here. You can still play and mark the activity finished.';
    launch.addEventListener('submit', () => {
        stopCurrent?.();
        if (finish) finish.hidden = false;
        if (!supported) return;
        start.disabled = false;
        status.textContent = 'Choose the game tab only. Reading stops when a score is saved or after 30 minutes. You can stop anytime.';
    });
    dialog?.addEventListener('close', () => stopThis?.());
    stop.onclick = () => stopThis?.();
    window.addEventListener('pagehide', () => stopThis?.());

    start.onclick = async () => {
        stopCurrent?.();
        let stream, worker, timeout, poll, checkTimer, candidate, stopped = false;
        const video = document.createElement('video');
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', { alpha:false });
        video.muted = video.playsInline = true;
        const control = new AbortController();
        function end(message = 'Sharing stopped. You can still finish manually.') {
            if (stopped) return;
            stopped = true;
            clearTimeout(timeout);
            clearTimeout(poll);
            clearInterval(checkTimer);
            control.abort();
            stream?.getTracks().forEach(track => track.stop());
            video.srcObject = null;
            canvas.width = canvas.height = 0;
            worker?.terminate();
            start.disabled = false;
            stop.hidden = true;
            if (finish) finish.hidden = false;
            status.textContent = message;
            stopCurrent = stopThis = null;
        }
        stopCurrent = stopThis = end;
        start.disabled = true;
        stop.hidden = false;
        if (finish) finish.hidden = true;
        const check = async () => {
            const response = await fetch(panel.dataset.check, { headers:{Accept:'application/json'}, cache:'no-store', signal:control.signal });
            if (!response.ok || !(await response.json()).allowed) throw new Error();
        };
        try {
            stream = await navigator.mediaDevices.getDisplayMedia({
                video:{displaySurface:'browser'}, audio:false, selfBrowserSurface:'exclude',
                monitorTypeSurfaces:'exclude', surfaceSwitching:'exclude',
            });
            if (stopped) { stream.getTracks().forEach(t => t.stop()); return; }
            const track = stream.getVideoTracks()[0];
            if (track?.getSettings().displaySurface !== 'browser') return end('Please share just the game tab, not a screen or window.');
            track.addEventListener('ended', () => end());
            status.textContent = 'Checking permission…';
            await check();
            if (stopped) return;
            timeout = setTimeout(() => end('Time is up. Sharing stopped.'), 30 * 60 * 1000);
            checkTimer = setInterval(() => check().catch(() => end('Sharing stopped. Check permission or reopen the game.')), 15000);
            video.srcObject = stream;
            await video.play();
            status.textContent = 'Preparing the score reader…';
            const { createWorker, PSM } = await import('tesseract.js');
            if (stopped) return;
            const base = panel.dataset.assets;
            worker = await createWorker(['eng','ara'], 1, {
                workerPath: base + '/worker.min.js', corePath:base, langPath:base,
                workerBlobURL:false, errorHandler:() => end('Reader unavailable. You can finish manually.'),
            });
            if (stopped) { worker.terminate(); return; }
            await worker.setParameters({ tessedit_pageseg_mode: PSM.SPARSE_TEXT });
            if (stopped) return;
            status.textContent = 'Reading the game tab. Leave the final score visible for a few seconds.';
            async function scan() {
                if (stopped) return;
                try {
                    if (!video.videoWidth || track.muted || video.readyState < 2) {
                        candidate = null;
                        poll = setTimeout(scan, 1500);
                        return;
                    }
                    const scale = Math.min(1, 1280/video.videoWidth, 900/video.videoHeight);
                    canvas.width = Math.round(video.videoWidth * scale);
                    canvas.height = Math.round(video.videoHeight * scale);
                    context.drawImage(video,0,0,canvas.width,canvas.height);
                    const {data} = await worker.recognize(canvas);
                    if (stopped) return;
                    const score = finalScore(data.text, data.confidence);
                    if (score && candidate === JSON.stringify(score)) {
                        status.textContent = 'Saving score…';
                        const response = await fetch(panel.dataset.save, {
                            method:'POST', signal:control.signal,
                            headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                            body:JSON.stringify(score),
                        });
                        if (stopped) return;
                        if (!response.ok || !(await response.json()).saved) return end('Score could not be saved. Refresh to check the activity.');
                        end('Score saved! ' + score.score + ' / ' + score.max_score + ' · Sharing stopped.');
                        launch.hidden = start.hidden = true;
                        if (finish) finish.hidden = true;
                        return;
                    }
                    candidate = score ? JSON.stringify(score) : null;
                    poll = setTimeout(scan, score ? 1300 : 3500);
                } catch { end('Could not read the score. You can finish manually.'); }
            }
            scan();
        } catch { end('Sharing did not start. Open the game first and select its tab.'); }
    };
}

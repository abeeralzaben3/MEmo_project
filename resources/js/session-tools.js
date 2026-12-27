import '../css/session-workspace.css';
import { RoomEvent, Track } from 'livekit-client';

export function sessionTools({element, room, query, call, change, refresh, state, connected, mediaStatus}) {
    const teacher = element.dataset.control === '1';
    const observer = element.hasAttribute('data-observe-room');
    const stage = query('.call-stage');
    const screen = query('[data-screen]');
    const canvas = query('[data-room-board]');
    const cursor = query('[data-cursor]');
    const ownCursor = cursor.cloneNode(false);
    stage.append(ownCursor);
    const share = query('[data-share]');
    const library = query('[data-library]');
    const pointer = query('[data-pointer]');
    const encoder = new TextEncoder();
    const decoder = new TextDecoder();
    let participants = {};
    let activeTrack, hideCursor, lastMove = 0, joined, verified = false, checking = false;


    function render() {
        const current = state();
        const view = current?.interaction.view ?? (current?.activity ? 'activity' : 'video');
        const mode = current?.interaction.mode ?? 'together';
        if (activeTrack || view !== stage.dataset.cursorView) ownCursor.hidden = cursor.hidden = true;
        stage.dataset.cursorView = view;
        stage.hidden = !activeTrack && view === 'video';
        screen.hidden = !activeTrack;
        query('[data-drawing]').hidden = !!activeTrack || view !== 'board';
        query('[data-practice]').hidden = !!activeTrack || view !== 'activity';
        query('[data-mode-label]').textContent = {demo:'Demonstration',practice:'Child practice',together:'Together'}[mode];
        if (teacher) {
            query('[data-mode]').value = mode;
            query('[data-view="stop"]').hidden = !current?.activity;
        }
        if (share) {
            share.disabled = !connected() || (!!activeTrack && !room.localParticipant.isScreenShareEnabled);
            share.textContent = room.localParticipant.isScreenShareEnabled ? 'Stop sharing' : 'Share screen';
        }
        query('[data-drawing] .sp-actions').hidden = observer || (mode === 'demo' && !teacher) || (mode === 'practice' && teacher);
        if (pointer) pointer.disabled = stage.hidden || !!activeTrack;
    }

    function showScreen(track, name) {
        if (activeTrack && activeTrack !== track) activeTrack.detach();
        activeTrack = track;
        const video = track.attach();
        video.muted = true;
        video.playsInline = true;
        screen.replaceChildren(name + ' is sharing', video);
        render();
    }
    function clearScreen(track) {
        if (!track || track !== activeTrack) return;
        track.detach();
        screen.replaceChildren();
        activeTrack = null;
        render();
    }
    async function toggleShare() {
        if (!connected()) { mediaStatus.textContent = 'Join the call first.'; return; }
        try {
            await room.localParticipant.setScreenShareEnabled(!room.localParticipant.isScreenShareEnabled, {audio:false});
        } catch {
            mediaStatus.textContent = 'Sharing was cancelled or unavailable. Allow screen capture and try again.';
        }
        render();
    }
    share?.addEventListener('click', toggleShare);
    room.on(RoomEvent.LocalTrackPublished, pub => {
        if (pub.source === Track.Source.ScreenShare && pub.track) showScreen(pub.track, teacher ? 'Specialist' : 'Child');
    });
    room.on(RoomEvent.LocalTrackUnpublished, pub => {
        if (pub.source === Track.Source.ScreenShare) clearScreen(activeTrack);
    });
    room.on(RoomEvent.TrackUnsubscribed, clearScreen);
    room.on(RoomEvent.Disconnected, () => { clearScreen(activeTrack); joined = null; render(); });
    room.on(RoomEvent.Connected, () => { joined = Date.now(); });
    const clock = setInterval(() => {
        if (!joined) return;
        const seconds = Math.floor((Date.now() - joined) / 1000);
        query('[data-call-clock]').textContent = [Math.floor(seconds / 60), seconds % 60].map(n => String(n).padStart(2,'0')).join(':');
        if (teacher && connected() && !verified && !checking && seconds % 8 === 1 && room.remoteParticipants.size) {
            checking = true;
            call(element.dataset.attendanceUrl,'POST',{}).then(data => {
                verified = data.attended;
                if (verified) mediaStatus.textContent = 'Both participants connected. Attendance verified.';
            }).catch(() => { mediaStatus.textContent = 'Attendance not verified. Retrying…'; }).finally(() => checking = false);
        }
    },1000);
    window.addEventListener('pagehide', () => clearInterval(clock), {once:true});

    function send(data, reliable = false) {
        if (!connected() || observer) return;
        room.localParticipant.publishData(encoder.encode(JSON.stringify(data)), {topic:'memo-workspace', reliable}).catch(() => {});
    }
    pointer?.addEventListener('click', () => pointer.setAttribute('aria-pressed', String(!pointing())));
    function pointing() { return pointer?.getAttribute('aria-pressed') === 'true'; }
    function surface() { return query('[data-drawing]').hidden ? query('[data-room-choice]') : canvas; }
    function placeCursor(marker, name, data) {
        const box = surface().getBoundingClientRect();
        const parent = stage.getBoundingClientRect();
        marker.textContent = marker.dataset.role = name;
        marker.hidden = false;
        marker.style.left = Math.min(parent.width - marker.offsetWidth, box.left-parent.left + box.width*data.x) + 'px';
        marker.style.top = Math.min(parent.height - marker.offsetHeight, box.top-parent.top + box.height*data.y) + 'px';
    }
    let hideOwnCursor;
    stage.addEventListener('pointerleave', () => {
        clearTimeout(hideOwnCursor);
        hideOwnCursor = setTimeout(() => ownCursor.hidden = true, 1800);
    });
    pointer?.addEventListener('click', () => ownCursor.hidden = true);
    stage.addEventListener('pointermove', event => {
        if (activeTrack || performance.now() - lastMove < 55 || !surface().contains(event.target)) return;
        const box = surface().getBoundingClientRect();
        lastMove = performance.now();
        const position = {x:(event.clientX-box.left)/box.width,y:(event.clientY-box.top)/box.height,revision:state()?.revision};
        clearTimeout(hideOwnCursor);
        if (pointing() && !observer) placeCursor(ownCursor, teacher ? "Specialist" : "Child", position);
        send(position);
    });
    let lastRefresh = 0;
    room.on(RoomEvent.DataReceived, (bytes, participant, kind, topic) => {
        const name = participants[participant?.identity];
        if (!name || topic !== 'memo-workspace' || bytes.length > 200) return;
        let data;
        try { data = JSON.parse(decoder.decode(bytes)); } catch { return; }
        if (!data || !Number.isSafeInteger(data.revision)) return;
        if (data.revision > (state()?.revision ?? -1) && performance.now() - lastRefresh > 150) {
            lastRefresh = performance.now();
            refresh();
        }
        if (data.revision !== state()?.revision || activeTrack || stage.hidden ||
            ![data.x,data.y].every(n => Number.isFinite(n) && n >= 0 && n <= 1)) return;
        placeCursor(cursor, name, data);
        clearTimeout(hideCursor);
        hideCursor = setTimeout(() => cursor.hidden = true, 2200);
    });

    function allowed() {
        const mode = state()?.interaction.mode;
        return !observer && !pointing() && !(mode === 'demo' && !teacher || mode === 'practice' && teacher);
    }
    query('[data-mode]')?.addEventListener('change', e => change('mode',{mode:e.target.value}));
    query('[data-undo]')?.addEventListener('click', () => { if (allowed()) change('undo'); });
    query('[data-room-clear]')?.addEventListener('click', () => { if (confirm('Clear the shared whiteboard for everyone?')) change('clear'); });
    element.querySelectorAll('[data-view]').forEach(button => button.addEventListener('click', () => change(button.dataset.view)));
    const toggle = query('[data-library-toggle]');
    toggle?.addEventListener('click', () => {
        library.hidden = !library.hidden;
        toggle.setAttribute('aria-expanded', String(!library.hidden));
    });
    library?.addEventListener('click', async event => {
        if (event.target.closest('[data-share-activity]')) return toggleShare();
        const button = event.target.closest('[data-launch]');
        if (!button) return;
        await change('select',{assignment_id:Number(button.dataset.launch)});
        if (state()?.activity?.assignment_id === Number(button.dataset.launch)) {
            const selector = document.querySelector('[data-room-result] [name=assignment_id]');
            if (selector) selector.value = button.dataset.launch;
            toggle.click();
        }
    });
    const form = document.querySelector('[data-room-result]');
    form?.addEventListener('submit', async event => {
        event.preventDefault();
        const submit = form.querySelector('[type=submit]');
        if (submit.disabled) return;
        submit.disabled = true;
        const status = form.querySelector('[data-form-status]');
        status.hidden = false;
        status.textContent = 'Saving…';
        try {
            const result = await call(form.action,'POST', Object.fromEntries(new FormData(form)));
            const option = form.elements.assignment_id.selectedOptions[0];
            const id = option.value;
            status.textContent = option.textContent + ' · Saved ' + result.score + '/' + result.max_score;
            const entry = library.querySelector('[data-library-entry="' + id + '"]');
            if (entry) {
                entry.querySelector('button')?.remove();
                const completed = document.createElement('small');
                completed.textContent = 'Done · ' + result.score + '/' + result.max_score;
                entry.append(completed);
                let group = [...library.querySelectorAll('h4')].find(h => h.textContent === 'Done');
                if (!group) {
                    group = document.createElement('h4');
                    group.textContent = 'Done';
                    library.append(group);
                }
                group.after(entry);
                library.querySelectorAll('h4').forEach(h => {
                    if (h.nextElementSibling?.tagName !== 'ARTICLE') h.remove();
                });
            }
            document.querySelector('[data-no-results]')?.remove();
            const row = document.createElement('div');
            row.className = 'sp-list-row';
            row.textContent = status.textContent + ' · ' + result.assistance.replaceAll('_',' ');
            if (result.star_url) {
                const award = document.createElement('button');
                award.className = 'sp-button';
                award.textContent = 'Award Star';
                award.addEventListener('click', async () => {
                    award.disabled = true;
                    try {
                        await call(result.star_url,'POST',{});
                        award.textContent = 'Star awarded';
                        await refresh();
                    } catch (error) {
                        award.disabled = false;
                        status.textContent = error.message;
                    }
                });
                row.append(award);
            }
            document.querySelector('[data-new-results]').prepend(row);
            option.remove();
            form.reset();
            form.hidden = !form.elements.assignment_id.options.length;
            await refresh();
            send({revision:state().revision}, true);
        } catch (error) { status.textContent = error.message; }
        finally { submit.disabled = !form.elements.assignment_id.options.length; }
    });
    return {
        render, allowed, setParticipants: value => participants = value,
        notify: revision => send({revision},true),
        receive(track, participant, attach, local, remote) {
            const name = participants[participant.identity];
            if (!name) return;
            if (track.source === Track.Source.ScreenShare) showScreen(track,name);
            else attach(track, observer && name === 'Child' ? local : remote);
        },
        brush: () => ({tool:query('[data-tool]').value, color:query('[data-ink]').value, size:Number(query('[data-size]').value)}),
    };
}

export function drawStroke(ctx, stroke) {
    const points = stroke.points ?? stroke;
    if (!points.length) return;
    const {width,height} = ctx.canvas;
    const x = points[0].x*width, y = points[0].y*height;
    const dx = points.at(-1).x*width-x, dy = points.at(-1).y*height-y;
    ctx.save();
    ctx.lineCap = ctx.lineJoin = 'round';
    ctx.lineWidth = stroke.size ?? 4;
    ctx.strokeStyle = stroke.color ?? '#500071';
    if (stroke.tool === 'eraser') ctx.globalCompositeOperation = 'destination-out';
    ctx.beginPath();
    if (stroke.tool === 'rectangle') ctx.rect(x,y,dx,dy);
    else if (stroke.tool === 'circle') ctx.arc(x,y,Math.hypot(dx,dy),0,2*Math.PI);
    else {
        ctx.moveTo(x,y);
        if (stroke.tool === 'line') ctx.lineTo(x+dx,y+dy);
        else for (const point of points) ctx.lineTo(point.x*width,point.y*height);
    }
    ctx.stroke();
    ctx.restore();
}

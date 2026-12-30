import { sessionTools, drawStroke } from './session-tools.js';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { Room, RoomEvent, Track } from 'livekit-client';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

async function call(url, method = 'GET', payload) {
    const response = await fetch(url, {
        method, credentials: 'same-origin', cache: 'no-store',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: payload === undefined ? undefined : JSON.stringify(payload),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw new Error(Object.values(data.errors ?? {}).flat().join(' ') || data.message || 'The request could not be completed.');
    }
    return data;
}

function chat(element) {
    const form = element.querySelector('[data-chat-form]');
    const history = element.querySelector('[data-chat-history]');
    const status = element.querySelector('[data-chat-status]');
    const input = form.elements.message;
    const readUrl = element.dataset.chatReadUrl;
    const splitChat = 'splitChat' in element.dataset;
    const workspace = element.closest('[data-message-workspace]');
    const firstMessage = element.querySelector('[data-chat-first-message]');
    const timeFormat = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    const seen = new Set([...history.querySelectorAll('[data-message-id]')].map((row) => Number(row.dataset.messageId)));
    let cursor = Math.max(0, ...seen);
    let updating = false;
    let requested = false;
    let echo;
    let readThrough = 0;
    let latestPreview = cursor;

    if (splitChat && element.dataset.newestPage === '1') history.scrollTop = history.scrollHeight;

    function updatePreview(message, time) {
        const contact = workspace?.querySelector('[data-chat-contact][aria-current]');
        if (!contact || message.id <= latestPreview) return;
        latestPreview = message.id;
        const preview = contact.querySelector('[data-chat-preview]');
        preview.textContent = message.message_content.replace(/\s+/g, ' ');
        preview.hidden = false;
        const lastTime = contact.querySelector('[data-chat-last-time]');
        lastTime.textContent = time.textContent;
        lastTime.dateTime = time.dateTime;
        lastTime.hidden = false;
        const previousGroup = contact.closest('[data-chat-group]');
        const recent = workspace.querySelector('[data-chat-group="recent"]');
        if (!recent) {
            contact.parentElement.prepend(contact);
            return;
        }
        recent.querySelector('h2').after(contact);
        recent.hidden = contact.hidden && !recent.querySelector('[data-chat-contact]:not([hidden])');
        if (previousGroup !== recent && !previousGroup.querySelector('[data-chat-contact]:not([hidden])')) {
            previousGroup.hidden = true;
            if (!previousGroup.querySelector('[data-chat-contact]')) workspace.querySelector('[data-new-chat]').hidden = true;
        }
    }

    function append(message) {
        if (seen.has(message.id)) return;
        seen.add(message.id);
        const owned = Number(element.dataset.actor) === Number(message.sender_id);
        const pinned = history.scrollHeight - history.scrollTop - history.clientHeight < 64;
        const row = document.createElement('p');
        const sender = document.createElement('strong');
        sender.textContent = owned ? 'You' : element.dataset.peer;
        row.dataset.messageId = message.id;
        if (owned) row.className = 'sp-sent';
        const time = document.createElement('time');
        time.dateTime = message.sent_at;
        time.textContent = timeFormat.format(new Date(message.sent_at));
        row.append(sender, document.createElement('br'), document.createTextNode(message.message_content), document.createElement('br'), time);
        const following = [...history.children].find((item) => Number(item.dataset.messageId) > message.id);
        history.insertBefore(row, following ?? null);
        if (firstMessage) firstMessage.hidden = true;
        if (splitChat && (pinned || owned)) history.scrollTop = history.scrollHeight;
        updatePreview(message, time);
    }

    async function markRead() {
        if (!readUrl || document.hidden || cursor <= readThrough) return;
        const through = cursor;
        const result = await call(readUrl, 'PATCH', { through });
        readThrough = through;
        const badge = workspace?.querySelector('[data-chat-contact][aria-current] [data-chat-unread]');
        if (badge) {
            badge.hidden = !result.unread;
            badge.textContent = result.unread;
            badge.setAttribute('aria-label', result.unread + ' unread messages');
        }
    }

    async function refresh() {
        if (element.dataset.newestPage !== '1') return;
        if (updating) {
            requested = true;
            return;
        }

        updating = true;
        try {
            do {
                requested = false;
                const url = new URL(element.dataset.historyUrl, location.href);
                url.searchParams.set('after', cursor);
                const batch = await call(url);
                batch.data.forEach(append);
                cursor = Math.max(cursor, ...batch.data.map((message) => message.id));
                requested ||= batch.has_more;
            } while (requested);
            await markRead();
            if (status.dataset.refreshError) {
                status.textContent = '';
                delete status.dataset.refreshError;
            }
        } catch {
            status.textContent = 'Message updates are unavailable. We will retry.';
            status.dataset.refreshError = '1';
        } finally {
            updating = false;
            if (requested) refresh();
        }
    }

    if (splitChat) input.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;
        event.preventDefault();
        form.requestSubmit();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = form.querySelector('[type="submit"]');
        if (submit.disabled || !input.value.trim()) return;
        submit.disabled = true;
        const text = input.value;
        try {
            const message = await call(form.action, 'POST', { message: text });
            if (input.value === text) input.value = '';
            if (element.dataset.newestPage !== '1') {
                location.assign(location.pathname + location.search.replace(/([?&])page=[^&]*(&|$)/, '$1').replace(/[?&]$/, ''));
                return;
            }
            append(message);
            await refresh();
            status.textContent = 'Message sent.';
        } catch (error) {
            status.textContent = error.message;
        } finally {
            submit.disabled = false;
        }
    });

    if (element.dataset.reverbKey && element.dataset.newestPage === '1') {
        try {
            echo = new Echo({
                broadcaster: 'reverb', Pusher, key: element.dataset.reverbKey, wsHost: element.dataset.reverbHost,
                wsPort: Number(element.dataset.reverbPort), wssPort: Number(element.dataset.reverbPort),
                forceTLS: element.dataset.reverbScheme === 'https', enabledTransports: ['ws', 'wss'],
                authEndpoint: '/broadcasting/auth', auth: { headers: { 'X-CSRF-TOKEN': csrf } },
            });
            echo.private(element.dataset.channel).listen('.memo.message.saved', refresh);
            echo.connector.pusher.connection.bind('connected', refresh);
        } catch {
            status.textContent = 'Using periodic message updates.';
        }
    }

    if (element.dataset.newestPage === '1') {
        const timer = setInterval(refresh, 5000);
        refresh();
        window.addEventListener('pagehide', () => {
            clearInterval(timer);
            echo?.disconnect();
        }, { once: true });
    }
}

function sharedRoom(element) {
    const query = (selector) => element.querySelector(selector);
    const observeOnly = 'observeRoom' in element.dataset;
    const canvas = query('[data-room-board]');
    const ctx = canvas.getContext('2d');
    const boardStatus = query('[data-room-status]');
    const mediaStatus = query('[data-media-status]');
    const join = query('[data-media-join]');
    const mutedJoin = query('[data-media-muted]');
    const leave = query('[data-media-leave]');
    const mic = query('[data-media-mic]');
    const camera = query('[data-media-camera]');
    const remote = query('[data-media-remote]');
    const local = query('[data-media-local]');
    const room = new Room({ adaptiveStream: true, dynacast: true });
    const attached = new Map();
    let state;
    let drawing = null;
    let writing = false;
    let timer;
    let connecting = false;
    let closed = false;
    let connected = false;

    let ending = false;
    let participants = {};
    const closeUrl = element.dataset.closeUrl;

    const tools = sessionTools({element, room, query, call, change, refresh, state:() => state, connected:() => connected && !closed, mediaStatus});

    function attachment(track, container, muted = false) {
        if (attached.has(track)) return;
        const media = track.attach();
        media.autoplay = true;
        media.muted = muted;
        media.playsInline = true;
        attached.set(track, media);
        container.append(media);
    }

    function detach(track) {
        track.detach().forEach((media) => media.remove());
        attached.delete(track);
    }

    function mediaButtons() {
        tools.render();
        join.disabled = closed || ending || connected || connecting;
        if (mutedJoin) mutedJoin.disabled = join.disabled;
        leave.disabled = closed || ending || (observeOnly && !connected && !connecting);
        mic.disabled = camera.disabled = observeOnly || !connected || closed;
        mic.hidden = observeOnly || !connected;
        camera.hidden = observeOnly || !connected;
        mic.setAttribute('aria-pressed', String(connected && room.localParticipant.isMicrophoneEnabled));
        camera.setAttribute('aria-pressed', String(connected && room.localParticipant.isCameraEnabled));
        mic.textContent = room.localParticipant.isMicrophoneEnabled ? 'Mute microphone' : 'Turn microphone on';
        camera.textContent = room.localParticipant.isCameraEnabled ? 'Turn camera off' : 'Turn camera on';
    }

    async function leaveRoom() {
        for (const publication of room.localParticipant.trackPublications.values()) {
            publication.track?.stop();
        }
        await room.disconnect(true);
    }

    room.on(RoomEvent.TrackSubscribed, (track, pub, participant) => tools.receive(track, participant, attachment, local, remote));
    room.on(RoomEvent.TrackUnsubscribed, detach);
    room.on(RoomEvent.LocalTrackPublished, (publication) => {
        if (publication.source === Track.Source.Camera && publication.track) attachment(publication.track, local, true);
        mediaButtons();
    });
    room.on(RoomEvent.LocalTrackUnpublished, (publication) => {
        if (publication.track) detach(publication.track);
        mediaButtons();
    });
    room.on(RoomEvent.AudioPlaybackStatusChanged, () => {
        const audioButton = query('[data-media-audio]');
        if (audioButton) audioButton.hidden = room.canPlaybackAudio;
    });
    room.on(RoomEvent.Reconnecting, () => { mediaStatus.textContent = 'Reconnecting to the call…'; });
    room.on(RoomEvent.Reconnected, () => { mediaStatus.textContent = 'Call reconnected.'; refresh(); });
    room.on(RoomEvent.Disconnected, () => {
        connected = false;
        for (const track of attached.keys()) detach(track);
        mediaButtons();
        mediaStatus.textContent = closed ? 'Session ended.' : 'Disconnected. Checking session status…';
        if (!closed && !ending) refresh();
    });

    let attempt = 0;
    join.addEventListener('click', () => connectCall(!observeOnly));
    mutedJoin?.addEventListener('click', () => connectCall(false));
    async function connectCall(enableDevices) {
        const currentAttempt = ++attempt;
        connecting = true;
        mediaButtons();
        mediaStatus.textContent = 'Connecting…';
        try {
            const token = await call(element.dataset.tokenUrl, 'POST', {});
            if (closed || currentAttempt !== attempt) return;
            participants = token.participants;
            tools.setParticipants(participants);
            try {
                await room.connect(token.server_url, token.participant_token);
            } catch {
                throw new Error('Video server unavailable. Check the LiveKit connection and try again.');
            }
            if (closed || currentAttempt !== attempt) {
                await leaveRoom();
                return;
            }
            connected = true;
            mediaStatus.textContent = observeOnly ? 'Connected as an observer.' : 'Connected. Turn on your microphone or camera when you are ready.';
            room.startAudio().catch(() => { query('[data-media-audio]').hidden = false; });
            if (enableDevices) {
                mediaStatus.textContent = 'Connected. Allow camera and microphone access to start video.';
                const devices = await Promise.allSettled([
                    room.localParticipant.setMicrophoneEnabled(true),
                    room.localParticipant.setCameraEnabled(true),
                ]);
                if (closed || currentAttempt !== attempt || !connected) return;
                const missing = ['microphone', 'camera'].filter((_, i) => devices[i].status === 'rejected');
                mediaStatus.textContent = missing.length
                    ? 'Connected. Check permissions or device availability for ' + missing.join(' and ') + '.'
                    : 'Connected. Camera and microphone are on.';
            }
        } catch (error) {
            if (currentAttempt === attempt && !closed) mediaStatus.textContent = error.message || 'The call could not connect.';
        } finally {
            if (currentAttempt === attempt) connecting = false;
            mediaButtons();
        }
    }

    room.on(RoomEvent.ParticipantDisconnected, participant => {
        // Only the child and specialist can end the room. Ignore departing observers.
        if (!observeOnly && connected && participants[participant.identity]) endCall(true);
    });
    leave.addEventListener('click', () => endCall(false));
    async function endCall(peerLeft) {
        if (closed || ending) return;
        if (!observeOnly && !peerLeft && !window.confirm('End this session for everyone? You won’t be able to rejoin.')) return;
        attempt++;
        connecting = false;
        ending = true;
        mediaButtons();
        try {
            if (observeOnly) {
                await leaveRoom();
                mediaStatus.textContent = 'You left the call.';
            } else {
                mediaStatus.textContent = 'Ending session…';
                const result = await call(closeUrl, 'POST', {});
                apply({ status: result.status, interaction: {}, board: [], stars: state?.stars ?? 0 });
            }
        } catch (error) {
            mediaStatus.textContent = 'Could not end the call. Please retry. ' + error.message;
            refresh();
        } finally {
            ending = false;
            mediaButtons();
        }
    }
    query('[data-media-audio]')?.addEventListener('click', async () => {
        try {
            await room.startAudio();
        } catch {
            mediaStatus.textContent = 'The browser blocked audio playback.';
        }
    });
    mic.addEventListener('click', async () => {
        try {
            await room.localParticipant.setMicrophoneEnabled(!room.localParticipant.isMicrophoneEnabled);
        } catch {
            mediaStatus.textContent = 'Check microphone permission and device availability.';
        }
        mediaButtons();
    });
    camera.addEventListener('click', async () => {
        try {
            const enabled = !room.localParticipant.isCameraEnabled;
            await room.localParticipant.setCameraEnabled(enabled);
            if (!enabled) {
                for (const [track, media] of attached) if (media.parentElement === local) detach(track);
            } else {
                const track = room.localParticipant.getTrackPublication(Track.Source.Camera)?.track;
                if (track) attachment(track, local, true);
            }
        } catch {
            mediaStatus.textContent = 'Check camera permission and device availability.';
        }
        mediaButtons();
    });

    function paint() {
        if (!ctx) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        for (const stroke of state?.board ?? []) drawStroke(ctx,stroke);
        if (drawing) drawStroke(ctx,{points:drawing,...tools.brush()});
    }

    function apply(next) {
        if (closed || (next.status === 'confirmed' && state && next.revision < state.revision)) return;
        const previous = state;
        state = next;
        tools.render();
        query('[data-instructions]').textContent = [next.activity?.goal,next.activity?.instructions].filter(Boolean).join(' · ');
        paint();
        query('[data-room-stars]').textContent = next.stars + (next.stars === 1 ? ' star awarded' : ' stars awarded');
        if (!previous || previous.revision !== next.revision || previous.activity?.assignment_id !== next.activity?.assignment_id) {
            query('[data-room-activity]').textContent = next.activity?.title ?? 'No activity selected';
            const container = query('[data-room-choice]');
            container.replaceChildren();
            if (next.activity?.choice) {
                const question = document.createElement('p');
                question.textContent = next.activity.choice.question;
                container.append(question);
                next.activity.choice.options.forEach((value, index) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'sp-button';
                    button.disabled = observeOnly || (next.interaction.mode === 'demo' && element.dataset.control !== '1') || (next.interaction.mode === 'practice' && element.dataset.control === '1');
                    button.textContent = value;
                    button.setAttribute('aria-pressed', String(index === next.interaction.selected_option));
                    button.addEventListener('click', () => tools.allowed() && change('answer', { option: index }));
                    container.append(button);
                });
            } else if (next.activity) {
                container.textContent = 'This activity is available for instruction. Shared interaction is supported for configured choice activities.';
            }
        }
        if (next.status !== 'confirmed' && !closed) {
            closed = true;
            attempt++;
            connecting = false;
            clearInterval(timer);
            boardStatus.textContent = next.status === 'outside_window' ? 'This room is outside its scheduled joining time.' : 'This session is closed.';
            element.querySelectorAll('.call-tools button, .call-tools select, [data-drawing] button, [data-room-choice] button').forEach((button) => { button.disabled = true; });
            mediaButtons();
            leaveRoom().catch(() => {});
            mediaStatus.textContent = 'Session ended.';
            if (element.dataset.exitUrl && ['completed', 'cancelled'].includes(next.status)) {
                window.location.replace(element.dataset.exitUrl);
            }
        }
    }

    async function refresh() {
        try {
            apply(await call(element.dataset.stateUrl));
        } catch (error) {
            boardStatus.textContent = error.message;
        }
    }

    async function change(action, data = {}) {
        if (observeOnly || !state || closed) return;
        if (writing) {
            boardStatus.textContent = 'Please wait for the last change to sync.';
            return;
        }
        writing = true;
        try {
            apply(await call(element.dataset.stateUrl, 'PATCH', { action, revision: state.revision, ...data }));
            tools.notify(state.revision);
            boardStatus.textContent = '';
        } catch (error) {
            boardStatus.textContent = error.message;
            await refresh();
        } finally {
            writing = false;
        }
    }

    const point = (event) => {
        const box = canvas.getBoundingClientRect();
        return { x: Math.min(1, Math.max(0, (event.clientX - box.left) / box.width)), y: Math.min(1, Math.max(0, (event.clientY - box.top) / box.height)) };
    };
    canvas.addEventListener('pointerdown', (event) => {
        if (!tools.allowed() || closed || !state || writing || drawing || event.button !== 0) return;
        canvas.setPointerCapture(event.pointerId);
        drawing = [point(event)];
    });
    canvas.addEventListener('pointermove', (event) => {
        if (!drawing || !canvas.hasPointerCapture(event.pointerId)) return;
        if (drawing.length >= 99) drawing = drawing.filter((_, i) => i % 2 === 0);
        else drawing.push(point(event));
        paint();
    });
    canvas.addEventListener('pointerup', (event) => {
        if (!drawing || !canvas.hasPointerCapture(event.pointerId)) return;
        const stroke = [...drawing, point(event)];
        drawing = null;
        paint();
        change('stroke', { points: stroke, ...tools.brush() });
    });
    canvas.addEventListener('pointercancel', () => { drawing = null; paint(); });
    timer = setInterval(refresh, 3500);
    refresh();
    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    });
    window.addEventListener('pagehide', () => {
        clearInterval(timer);
        if (closeUrl && !closed && !observeOnly) {
            fetch(closeUrl, {
                method: 'POST', credentials: 'same-origin', keepalive: true,
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            }).catch(() => {});
        }
        leaveRoom().catch(() => {});
    }, { once: true });
}

document.querySelectorAll('[data-chat]').forEach(chat);
document.querySelectorAll('[data-live-room]').forEach(sharedRoom);

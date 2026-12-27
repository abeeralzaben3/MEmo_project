(() => {
    const buddy = document.querySelector('#memo-guide');
    const status = buddy.querySelector('span');
    const page = buddy.dataset.page.split('.')[1];
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const player = new Audio();
    const prompts = [
        "أهلًا! أنا ميمو. شو بدّك نعمل؟",
        "أنا بسمعك.",
        "يلا نفتح مهامك!",
        "خلّينا نتعلّم سوا!",
        "خلّينا نشوف جلساتك.",
        "يلا نشوف إنجازاتك!",
        "نرجع للصفحة الرئيسية.",
        "اضغط على الزر اللي لوّنته بالأصفر.",
        "جرّب تختار يوم تاني من التقويم.",
        "لسّه ما في جلسة جاهزة.",
        "هون بتشوف قديش تقدّمت. أحسنت!",
        "احكيلي مهامي، أو جلساتي، أو بدي ألعب.",
        "ما سمعتك منيح. اضغط عليّ وجرّب كمان مرّة.",
        "اطلب من أهلك يسمحوا للمتصفّح يستخدم الميكروفون.",
        "الاستماع مش شغّال هسّه. جرّب متصفّح كروم.",
        "العفو! أنا هون عشان أساعدك.",
        "هلّأ إنت بالجلسة. خلّينا نسمع الأخصائي."
    ];
    const destinations = [
        ['tasks','clipboard',/مهام|مهمه|واجب|تاسك|tasks/],
        ['learning','book',/تعلم|دروس|درس|دراس|اتدرب|تمرين|العب|لعب|نشاط|انشط|learning/],
        ['sessions','video',/جلس|موعد|مواعيد|اخصائي|مكالم|اتصال|session/],
        ['progress','chart',/انجاز|تقدم|نجوم|نجم|نتيج|نتائج|نقاط|مكاف|progress/],
        ['home','home',/رئيس|رييس|بيت|ارجع|رجع|بدايه|home/],
    ];
    const steps = {
        home: '.memo-adventure-content .memo-child-action',
        tasks: '[data-notebook-page]:not([hidden]) [data-notebook-link]',
        learning: '[data-learning-grid] .learning-action',
        sessions: '.session-next .memo-child-primary',
        progress: '.progress-ring',
    };
    const history = [];
    let request, historyExpiry;
    let active, timer, speech, highlighted, highlightTimer, version = 0, greeted = false;
    function state(name, label = 'احكي مع ميمو') {
        buddy.dataset.state = name;
        buddy.setAttribute('aria-pressed', String(['listening','waiting','speaking'].includes(name)));
        buddy.setAttribute('aria-label', label);
        status.textContent = label;
    }
    function stop() {
        version++;
        request?.abort();
        request = null;
        clearTimeout(timer);
        player.onended = player.onerror = player.onplaying = null;
        player.pause();
        if (speech) { speech = null; window.speechSynthesis.cancel(); }
        const previous = active;
        active = null;
        previous?.abort();
        state('idle');
    }
    // Leave a short gap after playback so the microphone doesn't hear Memo's last word.
    function resumeListening() {
        if (document.hidden || page === 'session-room') return;
        const token = version;
        state('waiting','اضغط لإيقاف المحادثة');
        timer = setTimeout(() => {
            if (token === version && !document.hidden) listen();
        }, 350);
    }
    function say(index, after, failed = false, generated = null) {
        stop();
        const token = version;
        const text = generated?.reply ?? prompts[index];
        let done = false, fallback = false;
        function finish() {
            if (token !== version || done) return;
            done = true;
            clearTimeout(timer);
            speech = null;
            if (failed) state('error',text);
            else state('idle');
            after?.();
        }
        function playbackFailed() {
            if (token !== version || done) return;
            done = true;
            stop();
            state('error','تعذّر تشغيل الصوت');
        }
        function backup() {
            if (token !== version || fallback || done) return;
            fallback = true;
            player.pause();
            if (!window.speechSynthesis || !window.SpeechSynthesisUtterance) return playbackFailed();
            speech = new window.SpeechSynthesisUtterance(text);
            const voice = window.speechSynthesis.getVoices().find(v => /^ar/i.test(v.lang));
            speech.lang = voice?.lang || 'ar-JO';
            if (voice) speech.voice = voice;
            speech.onend = finish;
            speech.onerror = playbackFailed;
            speech.onstart = () => { if (token === version) state('speaking',text); };
            window.speechSynthesis.speak(speech);
        }
        state('waiting',text);
        if (generated && !generated.audio) {
            timer = setTimeout(stop,60000);
            return backup();
        }
        player.src = generated ? 'data:audio/wav;base64,' + generated.audio : buddy.dataset.sounds + '/' + index + '.wav';
        player.onplaying = () => state('speaking',text);
        player.onended = finish;
        player.onerror = backup;
        timer = setTimeout(() => { if (token === version) { stop(); state('error',text); } }, generated ? 60000 : 12000);
        player.play().catch(backup);
    }
    function guide() {
        const action = document.querySelector(steps[page]);
        highlighted?.classList.remove('memo-direction');
        clearTimeout(highlightTimer);
        if (action) {
            highlighted = action;
            action.classList.add('memo-direction');
            action.scrollIntoView({block:'center',behavior:'auto'});
            highlightTimer = setTimeout(() => action.classList.remove('memo-direction'), 12000);
        }
        say(page === 'progress' ? 10 : action ? 7 : page === 'sessions' ? 9 : 8, resumeListening);
    }
    async function chat(question) {
        stop();
        const token = version;
        const controller = request = new AbortController();
        state('waiting','ميمو بيفكّر');
        timer = setTimeout(() => controller.abort(),80000);
        try {
            const response = await fetch(buddy.dataset.chat, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                signal: controller.signal,
                body: JSON.stringify({message:question, page, history}),
            });
            if (!response.ok) throw new Error('Memo unavailable');
            const result = await response.json();
            if (version !== token) return;
            if (!result.reply) throw new Error('Empty reply');
            history.push({question,reply:result.reply});
            clearTimeout(historyExpiry);
            historyExpiry = setTimeout(() => { history.length = 0; }, 5 * 60 * 1000);
            if (history.length > 3) history.shift();
            say(null, resumeListening, false, result);
        } catch {
            if (version === token) say(11,null,true);
        }
    }

    function answer(words) {
        const clean = words.replace(/[أإآ]/g,'ا').replace(/ة/g,'ه').replace(/[ً-ْـ؟!.،]/g,'').trim().toLowerCase();
        if (/^(يا ميمو |ميمو )?(وقف|خلص|توقف|اسكت|الغاء|مع السلامه|بكفي|باي)$/.test(clean)) {
            history.length = 0;
            return stop();
        }
        if (/^(يا ميمو )?(دلني|دلني هون|وين اضغط|شو اضغط|فرجيني وين اضغط)$/.test(clean)) return guide();

        // Only explicit navigation commands can change pages. Model output is speech only.
        const navigation = /^(يا ميمو )?(افتح|خذني|وديني|روح|وين|ارجع|ورجيني|فرجيني|بدي اروح|بدي اشوف|بدي العب$|مهامي$|جلساتي$|انجازاتي$|الرئيسيه$)/.test(clean);
        const index = destinations.findIndex(([, , pattern]) => pattern.test(clean));
        if (navigation && index >= 0) {
            const [key,icon] = destinations[index];
            if (page === key) return guide();
            const link = document.querySelector('[data-memo-place="'+icon+'"]');
            if (link) return say(index+2, () => location.assign(link.href));
        }
        chat(words.trim().slice(0,450));
    }
    function listen() {
        stop();
        if (!Recognition || !window.isSecureContext) return say(14,null,true);
        try {
            const input = active = new Recognition();
            input.lang = 'ar-JO';
            input.continuous = false;
            input.interimResults = false;
            state('waiting','بانتظار الميكروفون');
            input.onstart = () => {
                if (active !== input) return;
                state('listening','ميمو بسمعك، اضغط للإيقاف');
                clearTimeout(timer);
                timer = setTimeout(stop,12000);
            };
            input.onresult = e => {
                if (active !== input) return;
                const words = e.results[0]?.[0]?.transcript;
                if (words) answer(words);
                else say(12);
            };
            input.onerror = e => {
                if (active !== input) return;
                if (['not-allowed','service-not-allowed','audio-capture'].includes(e.error)) say(13,null,true);
                else if (e.error === 'no-speech' || e.error === 'aborted') stop();
                else say(14,null,true);
            };
            input.onend = () => { if (active === input) stop(); };
            timer = setTimeout(() => say(13,null,true),30000);
            input.start();
        } catch { say(14,null,true); }
    }

    // Keep the character movable without treating a drag as microphone consent.
    let drag, moved = false;
    function place(x,y) {
        buddy.style.left = Math.max(0,Math.min(innerWidth-buddy.offsetWidth,x))+'px';
        buddy.style.top = Math.max(0,Math.min(innerHeight-buddy.offsetHeight,y))+'px';
        buddy.style.bottom = buddy.style.right = 'auto';
    }
    buddy.onpointerdown = e => {
        if (!e.isPrimary || e.button !== 0) return;
        moved = false;
        drag = { x:e.clientX, y:e.clientY, left:buddy.offsetLeft, top:buddy.offsetTop };
        buddy.setPointerCapture(e.pointerId);
    };
    buddy.onpointermove = e => {
        if (!drag || !e.isPrimary) return;
        const dx = e.clientX-drag.x, dy = e.clientY-drag.y;
        if (Math.hypot(dx,dy)>7) moved = true;
        if (moved) place(drag.left+dx,drag.top+dy);
    };
    buddy.onlostpointercapture = () => { drag = null; };
    window.addEventListener('resize', () => { if (buddy.style.left) place(buddy.offsetLeft,buddy.offsetTop); });
    buddy.onclick = e => {
        if (moved && e.detail) return;
        if (buddy.getAttribute('aria-pressed') === 'true') return stop();
        if (page === 'session-room') return say(16);
        if (!Recognition || !window.isSecureContext) return say(14,null,true);
        if (greeted) return listen();
        greeted = true;
        say(0, resumeListening);
    };
    document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });
    window.addEventListener('pagehide', () => { clearTimeout(historyExpiry); history.length = 0; stop(); });
})();

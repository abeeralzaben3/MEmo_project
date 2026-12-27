'use strict';

const landing = document.querySelector('.memo-landing');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Tabs
for (const section of landing.querySelectorAll('[data-tabs]')) {
    const tabs = Array.from(section.querySelectorAll('[role="tab"]'));
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));

    function activateTab(index, animate = true) {
        tabs.forEach((tab, position) => {
            const selected = position === index;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[position].hidden = !selected;
            const clip = section.querySelectorAll('video')[position];
            if (clip) clip.hidden = !selected;
            panels[position].classList.toggle('memo-reveal', selected && animate);
        });
    }

    activateTab(0, false);
    section.classList.add('is-ready');


    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateTab(index));
        tab.addEventListener('keydown', (event) => {
            const next = {
                ArrowRight: (index + 1) % tabs.length,
                ArrowLeft: (index - 1 + tabs.length) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            activateTab(next);
            tabs[next].focus();
        });
    });
}

// Activity previews run locally and never write to a child's record.
function shuffled(values) {
    const items = [...values];
    for (let i = items.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [items[i], items[j]] = [items[j], items[i]];
    }
    return items;
}
for (const card of landing.querySelectorAll('[data-game]')) {
    const board = card.querySelector('.tour-board');
    const status = card.querySelector('[role=status]');
    const signup = card.querySelector('[data-auth-open]');
    const instruction = status.textContent;
    function option(label, action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.addEventListener('click', () => action(button));
        board.append(button);
        return button;
    }
    function finish() {
        status.textContent = 'Great job! You did it.';
        board.replaceChildren();
        option('Play again', start).focus({preventScroll:true});
        signup.hidden = false;
    }
    function start() {
        board.replaceChildren();
        signup.hidden = true;
        status.textContent = instruction;
        if (card.dataset.game === 'memory') {
            let first, locked = false;
            shuffled(['☀','★','☀','★']).forEach((symbol,i) => {
                const tile = option('?', button => {
                    if (locked || first === button) return;
                    button.textContent = symbol;
                    button.removeAttribute('aria-label');
                    if (!first) { first = button; return; }
                    locked = true;
                    const match = first.textContent === symbol;
                    status.textContent = match ? 'A match!' : 'Look again. Try another pair.';
                    setTimeout(() => {
                        if (match) return finish();
                        for (const item of [first,button]) {
                            item.textContent = '?';
                            item.setAttribute('aria-label',item.dataset.label);
                        }
                        first = null;
                        locked = false;
                    },850);
                });
                tile.dataset.label = 'Flip card ' + (i + 1);
                tile.setAttribute('aria-label', tile.dataset.label);
            });
        } else if (card.dataset.game === 'math') {
            const count = 2 + Math.floor(Math.random()*4);
            const stars = document.createElement('strong');
            stars.textContent = '★ '.repeat(count);
            stars.setAttribute('aria-label',count+' stars');
            board.append(stars);
            shuffled([count-1,count,count+1]).forEach(n => option(n, () => {
                if (n === count) finish();
                else status.textContent = 'Count each star once. Try again!';
            }));
        } else {
            const order = ['Wet hands','Soap & scrub','Rinse','Dry'];
            let next = 0;
            shuffled(order).forEach(label => option(label, button => {
                if (order[next] !== label) { status.textContent = 'Try again. Next, ' + order[next].toLowerCase() + '.'; return; }
                button.disabled = true;
                button.textContent = '✓ ' + label;
                if (++next === order.length) finish();
                else status.textContent = 'Good! What comes next?';
            }));
        }
        board.querySelector('button').focus({preventScroll:true});
    }
    board.querySelector('button').addEventListener('click', start);
}

// Only run the illustration while its step is visible.
if (!reducedMotion && 'IntersectionObserver' in window) {
    const scenes = new IntersectionObserver(entries => {
        for (const entry of entries) entry.target.classList.toggle('is-playing', entry.isIntersecting);
    }, {threshold:0.12});
    landing.querySelectorAll('.step-art').forEach(scene => scenes.observe(scene));
}

// Active navigation link
const navLinks = Array.from(landing.querySelectorAll('.memo-nav a'));
const targets = navLinks.map((link) => document.querySelector(link.hash)).filter((el) => el && el !== landing);

function syncNav() {
    landing.querySelector('.memo-header').classList.toggle('is-scrolled', scrollY > 50);
    let id = 'home';
    targets.forEach((section) => {
        if (section.getBoundingClientRect().top < window.innerHeight * 0.4) id = section.id;
    });
    navLinks.forEach((link) => {
        if (link.hash === `#${id}`) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
    });
}
window.addEventListener('scroll', syncNav, { passive: true });
syncNav();

// Login and register dialog
const authDialog = landing.querySelector('#memo-auth-dialog');
const authForms = Array.from(authDialog.querySelectorAll('[data-auth-form]'));
const confirmation = authDialog.querySelector('[data-auth-confirmation]');
const registrationRole = authDialog.querySelector('#memo-register-role');
const specialistFields = authDialog.querySelector('[data-specialist-fields]');
let authOpener = null;

function showAuthForm(mode) {
    confirmation.hidden = true;
    const selected = authForms.find((form) => form.dataset.authForm === mode);
    authForms.forEach((form) => { form.hidden = form !== selected; });
    if (mode === 'register') showPage(pageIndex);
    authDialog.dataset.mode = mode;
    const header = authDialog.querySelector('.auth-head');
    header.hidden = false;
    const heading = header.querySelector('#memo-auth-' + mode + '-title');
    header.querySelectorAll('h2').forEach(title => title.hidden = title !== heading);
    header.querySelectorAll('button').forEach(tab => tab.setAttribute('aria-pressed', tab.dataset.authSwitch === mode));
    authDialog.setAttribute('aria-labelledby', heading.id);
    return heading;
}

landing.querySelectorAll('[data-auth-open]').forEach((button) => {
    button.addEventListener('click', () => {
        authOpener = button;
        if (button.dataset.authRole) {
            registrationRole.value = button.dataset.authRole;
            syncSpecialistFields();
        }
        const heading = showAuthForm(button.dataset.authOpen);
        authDialog.showModal();
        authDialog.scrollTop = 0;
        heading.focus({ preventScroll: true });
    });
});

authDialog.querySelectorAll('[data-auth-switch]').forEach((button) => {
    button.addEventListener('click', () => {
        if (button.getAttribute('aria-pressed') === 'true') return;
        const heading = showAuthForm(button.dataset.authSwitch);
        authDialog.scrollTop = 0;
        heading.focus({ preventScroll: true });
    });
});

function syncSpecialistFields() {
    const isSpecialist = registrationRole.value === 'specialist';
    specialistFields.disabled = !isSpecialist;
    specialistFields.hidden = !isSpecialist;
}
const registration = registrationRole.form;
const certificate = registration.elements.namedItem('credential');
certificate.addEventListener('change', () => {
    const file = certificate.files[0];
    certificate.setCustomValidity(!file ? '' : !/\.pdf$/i.test(file.name) || (file.type && file.type !== 'application/pdf')
        ? 'Choose a PDF certificate.' : file.size > 5120 * 1024 ? 'Choose a PDF up to 5 MB.' : '');
    certificate.reportValidity();
});
registration.addEventListener('reset', () => certificate.setCustomValidity(''));
const pages = [...registration.querySelectorAll('[data-page]')];
const previous = registration.querySelector('[data-back]');
const forward = registration.querySelector('[data-forward]');
const submitRegistration = registration.querySelector('[type=submit]');
let pageIndex = 0;
function availablePages() {
    return pages.filter(page => page !== specialistFields || registrationRole.value === 'specialist');
}
function showPage(index) {
    const current = availablePages();
    pageIndex = index;
    registration.scrollTop = 0;
    pages.forEach(page => page.hidden = page !== current[index]);
    previous.hidden = index === 0;
    forward.hidden = index === current.length - 1;
    submitRegistration.hidden = !forward.hidden;
    registration.querySelector('[data-step-title]').textContent =
        'Step ' + (index+1) + ' of ' + current.length + ' · ' + current[index].dataset.page;
    authDialog.scrollTop = 0;
}
function movePage(delta) {
    const current = availablePages();
    if (delta > 0) {
        for (const field of current[pageIndex].querySelectorAll('input,select,textarea')) {
            if (!field.reportValidity()) return;
        }
    }
    showPage(pageIndex + delta);
    current[pageIndex].querySelector('input,select,textarea').focus();
}
previous.addEventListener('click', () => movePage(-1));
forward.addEventListener('click', () => movePage(1));
registrationRole.addEventListener('change', () => { syncSpecialistFields(); showPage(0); });
registration.addEventListener('keydown', event => {
    if (event.key === 'Enter' && event.target.tagName === 'INPUT' && !forward.hidden) {
        event.preventDefault();
        movePage(1);
    }
});
registration.addEventListener('invalid', event => {
    const index = availablePages().indexOf(event.target.closest('[data-page]'));
    if (index >= 0 && index < pageIndex) showPage(index);
}, true);
syncSpecialistFields();

authForms.forEach((form) => {
    const errors = form.querySelector('[data-auth-errors]');
    const submit = form.querySelector('[type="submit"]');
    const submitLabel = submit.textContent.trim();
    const fieldErrors = new Map();
    const passwords = form.querySelectorAll('input[type="password"]');
    passwords.forEach(input => {
        const wrap = document.createElement('span');
        wrap.className = 'auth-password';
        const eye = document.createElement('button');
        eye.type = 'button';
        eye.setAttribute('aria-controls', input.id);
        eye.innerHTML = '<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3 3L21 21"/></svg>';
        function reveal(visible) {
            input.type = visible ? 'text' : 'password';
            eye.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        }
        reveal(false);
        eye.onclick = () => reveal(input.type === 'password');
        form.addEventListener('reset', () => reveal(false));
        input.before(wrap);
        wrap.append(input, eye);
    });
    form.addEventListener('reset', () => {
        errors.hidden = true;
    });

    function showErrors(messages) {
        const list = document.createElement('ul');
        messages.forEach((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            list.append(item);
        });
        errors.replaceChildren(list);
        errors.hidden = false;
        if (authDialog.open && !form.hidden) errors.focus();
    }

    function clearFieldError(field) {
        const error = fieldErrors.get(field);
        if (!error) return;
        const descriptions = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== error.id);
        if (descriptions.length) field.setAttribute('aria-describedby', descriptions.join(' '));
        else field.removeAttribute('aria-describedby');
        field.removeAttribute('aria-invalid');
        error.remove();
        fieldErrors.delete(field);
    }

    function showValidationErrors(messages) {
        if (form.dataset.authForm !== 'register') {
            showErrors(Object.values(messages).flat());
            return;
        }

        const general = [];
        for (const [name, fieldMessages] of Object.entries(messages)) {
            const field = form.elements.namedItem(name);
            const label = field?.closest?.('label');
            if (!label || !field.id || field.matches(':disabled')) {
                general.push(...fieldMessages);
                continue;
            }
            const error = document.createElement('span');
            error.className = 'memo-auth-field-error';
            error.id = field.id + '-error';
            error.textContent = fieldMessages.join(' ');
            label.append(error);
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), error.id].filter(Boolean).join(' '));
            fieldErrors.set(field, error);
        }
        const errorPage = fieldErrors.keys().next().value?.closest('[data-page]');
        if (errorPage) showPage(availablePages().indexOf(errorPage));
        if (general.length) showErrors(general);
        else if (authDialog.open && !form.hidden) fieldErrors.keys().next().value?.focus();
    }

    form.addEventListener('input', (event) => clearFieldError(event.target));
    form.addEventListener('reset', () => fieldErrors.forEach((_, field) => clearFieldError(field)));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled) return;
        if (form === registration && !forward.hidden) { movePage(1); return; }

        const data = new FormData(form);
        const switches = authDialog.querySelectorAll('.auth-tabs button');
        previous.disabled = true;
        submit.disabled = true;
        submit.textContent = form.dataset.authForm === 'login' ? 'Signing in…' : 'Submitting…';
        switches.forEach((button) => { button.disabled = true; });
        form.setAttribute('aria-busy', 'true');
        fieldErrors.forEach((_, field) => clearFieldError(field));
        errors.hidden = true;
        passwords.forEach((input) => { input.value = ''; });

        try {
            const options = {
                method: form.method,
                mode: 'same-origin',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                body: data,
            };
            let response = await fetch(form.action, options);
            if (response.status === 419 && form.dataset.authRefresh) {
                const page = await fetch(form.dataset.authRefresh, {
                    mode: 'same-origin', credentials: 'same-origin', cache: 'no-store',
                });
                if (page.ok) {
                    const markup = new DOMParser().parseFromString(await page.text(), 'text/html');
                    const token = markup.querySelector('[data-auth-form="login"] [name="_token"]')?.value;
                    if (token) {
                        authForms.forEach((item) => {
                            const input = item.elements.namedItem('_token');
                            input.defaultValue = input.value = token;
                        });
                        data.set('_token', token);
                        response = await fetch(form.action, options);
                    }
                }
            }
            const result = await response.json().catch(() => null);

            if (response.status === 422 && result?.errors) {
                showValidationErrors(result.errors);
                return;
            }
            if (!response.ok) {
                const message = {
                    413: 'The upload is too large. Please choose a smaller document.',
                    419: 'Your session expired. Reload the page and try again.',
                    429: 'Too many attempts. Wait a moment and try again.',
                }[response.status] ?? 'Memo could not complete your request. Please try again.';
                showErrors([message]);
                return;
            }

            if (!result || typeof result.message !== 'string') {
                showErrors(['Memo could not confirm the result. Check your details before trying again.']);
                return;
            }

            pageIndex = 0;
            form.reset();
            syncSpecialistFields();
            if (result.csrf_token) {
                authForms.forEach((authForm) => {
                    const token = authForm.elements.namedItem('_token');
                    token.defaultValue = result.csrf_token;
                    token.value = result.csrf_token;
                });
            }
            const destination = form.dataset.authNext || result.redirect || form.dataset.authFallback;
            if (destination) {
                window.location.assign(destination);
                return;
            }
            if (authDialog.open && !form.hidden) {
                form.hidden = true;
                confirmation.hidden = false;
                authDialog.querySelector('.auth-head').hidden = true;
                const heading = confirmation.querySelector('h2');
                heading.textContent = result.verification_status === 'pending' ? 'Application received' : 'Account created';
                confirmation.querySelector('[data-auth-confirmation-message]').textContent = result.message;
                confirmation.querySelector('[data-auth-switch]').hidden = result.verification_status === 'pending';
                authDialog.setAttribute('aria-labelledby', heading.id);
                authDialog.scrollTop = 0;
                heading.focus({ preventScroll: true });
            }
        } catch {
            showErrors(['Memo could not complete your request. Please try again.']);
        } finally {
            previous.disabled = false;
            submit.disabled = false;
            submit.textContent = submitLabel;
            form.removeAttribute('aria-busy');
            switches.forEach((button) => { button.disabled = false; });
        }
    });
});

authDialog.querySelectorAll('[data-auth-close]').forEach((button) => {
    button.addEventListener('click', () => authDialog.close());
});
authDialog.addEventListener('close', () => {
    pageIndex = 0;
    authForms.forEach((form) => form.reset());
    syncSpecialistFields();
    authOpener?.focus({ preventScroll: true });
    authOpener = null;
});

if (authDialog.hasAttribute('data-auth-auto-open')) {
    const heading = showAuthForm('login');
    authDialog.showModal();
    heading.focus({ preventScroll: true });
}

// Play only the visible scene and respect an explicit pause across tab changes.
for (const scene of landing.querySelectorAll('.memo-motion')) {
    const toggle = scene.querySelector('button');
    const preference = matchMedia('(prefers-reduced-motion: reduce)');
    let paused = preference.matches;
    let visible = !('IntersectionObserver' in window);
    function syncScene() {
        const active = scene.querySelector('video:not([hidden])');
        for (const clip of scene.querySelectorAll('video')) {
            if (clip !== active || paused || !visible) clip.pause();
            else clip.play().catch(() => { if (clip === active && !clip.hidden && visible && clip.paused) showState(false); });
        }
        showState(active && !active.paused);
    }
    function showState(playing) {
        toggle.textContent = playing ? 'Ⅱ' : '▶';
        toggle.setAttribute('aria-label', playing ? 'Pause animation' : 'Play animation');
    }
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        paused = !scene.querySelector('video:not([hidden])').paused;
        syncScene();
    });
    preference.addEventListener('change', () => { paused = preference.matches; syncScene(); });
    new MutationObserver(syncScene).observe(scene, {subtree:true, attributes:true, attributeFilter:['hidden']});
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            syncScene();
        }).observe(scene);
    } else syncScene();
}


const answers = [...landing.querySelectorAll('#faq details')];
const faqPicture = landing.querySelector('.faq-picture');
function celebrateQuestion() {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    faqPicture.querySelector('.faq-star').animate([
        {opacity:0,transform:'scale(.8)'}, {opacity:1,transform:'scale(1.1)'},
        {opacity:0,transform:'scale(1.32)'}
    ], {duration:900});
}
answers.forEach(answer => answer.addEventListener('toggle', () => {
    if (!answer.open) return;
    answers.forEach(other => { if (other !== answer) other.open = false; });
    celebrateQuestion();
}));

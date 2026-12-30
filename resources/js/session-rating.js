import '../css/session-rating.css';

export function revealSession() {
    const target = document.querySelector('[data-selected-session]');
    if (!target) return;
    target.closest('dialog:not([open])')?.showModal();
    target.open = true;
    target.scrollIntoView({block:'center', behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'});
    target.querySelector('summary').focus({preventScroll:true});
}

document.addEventListener('change', event => {
    const form = event.target.closest('.session-rating');
    if (form) form.querySelector('output').textContent = event.target.value + ' of 5 selected.';
});

document.addEventListener('submit', async event => {
    const form = event.target.closest('.session-rating');
    if (!form) return;
    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled) return;
    const body = new FormData(form);
    const output = form.querySelector('output');
    const field = form.querySelector('fieldset');
    field.disabled = button.disabled = true;
    output.textContent = 'Saving…';
    try {
        const response = await fetch(form.action, {method:'POST', headers:{Accept:'application/json'}, body});
        const data = await response.json();
        if (!response.ok || !data.rating) throw new Error();
        output.textContent = 'Thank you! Rating saved · ' + data.rating + '/5';
        button.remove();
    } catch {
        output.textContent = 'Could not save. Refresh to check your rating or try again.';
        field.disabled = button.disabled = false;
    }
});
document.addEventListener('click', event => {
    const link = event.target.closest('a[href^="#evaluation-"]');
    if (link) {
        const target = document.getElementById(link.hash.slice(1));
        if (target) {
            target.closest('dialog:not([open])')?.showModal();
            target.open = true;
        }
    }
});
revealSession();

import './score-reader.js';
import '../css/learning-cards.css';

document.querySelectorAll('[data-learning-slot]').forEach(slot => {
    const dialog = slot.querySelector('.learning-details');
    slot.querySelector('.learning-header').addEventListener('click', () => dialog.showModal());
    dialog.querySelector('.learning-close').addEventListener('click', () => dialog.close());
    if (slot.closest('[data-learning-grid]')?.dataset.learningFocus === slot.id) dialog.showModal();
});

document.querySelectorAll('[data-launch]').forEach(element => {
    const form = element.tagName === 'FORM';
    element.addEventListener(form ? 'submit' : 'click', event => {
        const finish = element.parentElement.querySelector('[data-finish-task]');
        if (form && finish) finish.hidden = false;
        const name = 'memoActivity' + Date.now();
        const popup = window.open('', name, 'popup,width=1080,height=760,resizable=yes,scrollbars=yes');
        if (!popup) {
            element.target = '_blank';
            return;
        }
        popup.opener = null;
        if (form) {
            element.target = name;
        } else {
            event.preventDefault();
            popup.location.replace(element.href);
        }
    });
});

document.querySelectorAll('[data-activity-draft]').forEach((form) => {
    const generate = form.querySelector('[data-generate-draft]');
    const status = form.querySelector('[data-draft-status]');
    const fields = form.querySelector('[data-draft-fields]');
    const cover = form.querySelector('[data-draft-cover]');
    const fallback = cover.src;
    let generatedInstructions = null;

    form.addEventListener('input', event => {
        if (!['title', 'type', 'difficulty', 'url'].includes(event.target.name)) return;
        form.elements.cover_token.value = '';
        fields.hidden = true;
        fields.querySelectorAll('[data-draft-field]').forEach(field => { field.value = ''; });
        if (form.elements.instructions.value === generatedInstructions) form.elements.instructions.value = '';
        generatedInstructions = null;
        status.textContent = '';
    });

    generate.addEventListener('click', async () => {
        if (!form.reportValidity()) return;
        generate.disabled = true;
        const buttons = form.querySelectorAll('[type=submit]');
        buttons.forEach(button => { button.disabled = true; });
        status.textContent = 'Preparing an activity draft…';
        try {
            const input = new FormData(form);
            const response = await fetch(form.dataset.activityDraft, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: input,
            });
            const draft = await response.json();
            if (!response.ok) throw new Error(draft.message || 'The activity draft is unavailable.');
            if (['title', 'type', 'difficulty', 'url'].some((key) => form.elements[key].value !== input.get(key))) {
                status.textContent = 'The activity fields changed. Generate a new preview for the current activity.';
                return;
            }

            form.querySelectorAll('[data-draft-field]').forEach((field) => {
                field.value = draft[field.dataset.draftField];
            });
            generatedInstructions = draft.instructions;
            form.elements.cover_token.value = draft.cover_token || '';
            cover.src = draft.cover || fallback;
            cover.alt = draft.cover ? draft.image_alt : '';
            fields.hidden = false;
            status.textContent = 'Review this draft against the linked activity. The site was not verified.'
                + (draft.cover ? '' : ' A library illustration is shown because an AI cover is unavailable.');
        } catch (error) {
            status.textContent = error.message;
        } finally {
            generate.disabled = false;
            buttons.forEach(button => { button.disabled = false; });
        }
    });
});

document.querySelectorAll('[data-check-link]').forEach(button => {
    button.addEventListener('click', () => {
        const input = button.form.elements.url;
        if (input.reportValidity() && new URL(input.value).protocol === 'https:') {
            window.open(input.value, '_blank', 'noopener,noreferrer');
        }
    });
});

const assignment = document.querySelector('#library-assign');
if (assignment) {
    const form = assignment.querySelector('form');
    const child = form?.elements.child_id;
    const search = form?.querySelector('[data-find-child]');
    const children = child ? Array.from(child.options).slice(1) : [];
    function updateSubmit() {
        form.querySelector('[type=submit]').disabled = !child.value;
    }
    function filterChildren() {
        const query = search.value.trim().toLowerCase();
        const matches = children.filter(option => option.text.toLowerCase().includes(query));
        child.replaceChildren(new Option(matches.length ? 'Choose a child' : 'No matching children', ''), ...matches);
        child.value = '';
        updateSubmit();
    }
    search?.addEventListener('input', filterChildren);
    child?.addEventListener('change', updateSubmit);
    document.querySelectorAll('[data-library-assign]').forEach(button => {
        button.addEventListener('click', () => {
            button.closest('dialog')?.close();
            const data = button.dataset;
            assignment.querySelector('[data-selected-title]').textContent = data.title;
            if (form) {
                form.reset();
                filterChildren();
                form.querySelector('[data-form-status]').hidden = true;
                const external = data.source === 'external';
                form.elements.source.value = data.source;
                const activity = form.querySelector('[data-activity-id]');
                activity.name = external ? 'external_activity_id' : 'activity_id';
                activity.value = data.id;
                const level = form.elements.activity_level_id;
                level.disabled = external;
                level.closest('label').hidden = external;
                level.replaceChildren(...Object.entries(JSON.parse(data.levels)).map(([id, text]) => new Option(text, id)));
                form.elements.instructions.value = data.instructions || 'Complete ' + data.title + '.';
            }
            assignment.showModal();
            search?.focus();
        });
    });
    document.querySelector('[data-auto-assign]')?.click();
}

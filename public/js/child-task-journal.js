const reduceNotebookMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

document.querySelectorAll('[data-notebook-page]').forEach((page) => {
    const link = page.querySelector('[data-notebook-link]');
    if (!link) return;
    page.addEventListener('click', (event) => {
        if (!event.target.closest('a, button') && !window.getSelection()?.toString()) link.click();
    });
});

document.querySelectorAll('[data-task-notebook]').forEach((notebook) => {
    const pages = [...notebook.querySelectorAll('[data-notebook-page]')];
    const controls = notebook.querySelector('[data-notebook-controls]');
    const position = controls.querySelector('[data-notebook-position]');
    const buttons = [...controls.querySelectorAll('[data-notebook-step]')];
    let current = 0;
    let turning = false;

    function showPage(index) {
        pages.forEach((page, pageIndex) => { page.hidden = pageIndex !== index; });
        position.textContent = `Task ${index + 1} of ${pages.length}`;
        buttons.forEach((button) => {
            const destination = index + Number(button.dataset.notebookStep);
            button.setAttribute('aria-disabled', String(destination < 0 || destination >= pages.length));
        });
    }

    controls.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-notebook-step]');
        if (!button || turning || button.getAttribute('aria-disabled') === 'true') return;

        const direction = Number(button.dataset.notebookStep);
        const next = current + direction;
        const animate = !reduceNotebookMotion.matches && typeof pages[current].animate === 'function';
        if (!animate) {
            current = next;
            showPage(current);
            return;
        }

        turning = true;
        const turningPage = pages[direction === 1 ? current : next];
        const flat = { transform: 'rotateX(0deg)', filter: 'brightness(1)' };
        const lifted = { transform: 'rotateX(35deg)', filter: 'brightness(.94)', offset: .32 };
        const folded = { transform: 'rotateX(94deg)', filter: 'brightness(.87)' };

        pages[next].hidden = false;
        pages[current].inert = true;
        pages[next].inert = true;
        turningPage.setAttribute('data-turning', '');

        try {
            await turningPage.animate([flat, lifted, folded], {
                duration: 450,
                easing: 'cubic-bezier(.4, 0, .25, 1)',
                direction: direction === 1 ? 'normal' : 'reverse',
                fill: 'backwards',
            }).finished;
        } finally {
            pages[current].inert = false;
            pages[next].inert = false;
            current = next;
            showPage(current);
            turningPage.removeAttribute('data-turning');
            turning = false;
        }
    });

    showPage(current);
    controls.hidden = false;
});

for (const form of document.querySelectorAll('[data-preview]')) {
  const status = form.querySelector('[role="status"]');

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    status.textContent = 'Preview only. Your details were not sent.';
  });

  form.querySelector('[data-reset]')?.addEventListener('click', () => {
    status.textContent = 'Password reset will be available after Laravel integration.';
  });
}

for (const button of document.querySelectorAll('[data-toggle]')) {
  const input = document.getElementById(button.dataset.toggle);

  button.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Hide' : 'Show';
    button.setAttribute('aria-pressed', String(show));
  });

  button.hidden = false;
}
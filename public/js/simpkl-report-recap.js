(() => {
    const form = document.querySelector('[data-pr-filter]');
    if (!form) return;
    const select = form.querySelector('select[name="periode"]');
    const submit = form.querySelector('button[type="submit"]');
    if (!select || !submit || typeof form.requestSubmit !== 'function') return;
    select.addEventListener('change', () => form.requestSubmit());
    submit.hidden = true;
    form.classList.add('pr-auto-filter');
})();

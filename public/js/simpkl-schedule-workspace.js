(() => {
  const form = document.querySelector('.sc-form');
  if (!form) return;
  const mode = form.querySelector('#sc-mode');
  const start = form.querySelector('#sc-in');
  const end = form.querySelector('#sc-out');
  const tolerance = form.querySelector('#sc-limit');
  const preview = form.querySelector('#sc-preview-limit');
  const opening = form.querySelector('#sc-open');
  const fields = [opening, start, end, tolerance].filter(Boolean);
  const updatePreview = () => {
    if (opening) {
      opening.max = start.value;
      opening.setCustomValidity(opening.value && start.value && opening.value > start.value ? 'Jam pembukaan harus pada atau sebelum jam masuk.' : '');
    }
    const parts = start.value.split(':').map(Number);
    const minutes = Number(tolerance.value);
    const total = parts[0] * 60 + parts[1] + minutes;
    preview.textContent = start.value && tolerance.value !== '' && Number.isInteger(minutes) && minutes >= 0 && minutes <= 240 && total < 1440 ? `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}` : '—';
  };
  const updateMode = () => {
    const hidden = mode && mode.value === '0';
    fields.forEach(field => { field.disabled = Boolean(hidden); });
    form.querySelectorAll('.sc-custom-time').forEach(el => { el.hidden = Boolean(hidden); });
    updatePreview();
  };
  if (mode) mode.addEventListener('change', updateMode);
  fields.forEach(field => field.addEventListener('input', updatePreview));
  updateMode();
})();

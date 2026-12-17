(function () {
  'use strict';
  const panel = document.querySelector('.activity-panel[data-per-page]');
  if (!panel) return;
  const media = window.matchMedia('(max-width: 900px)');
  const perPage = Number(panel.dataset.perPage);
  function syncPageSize() {
    const size = media.matches ? 5 : 20;
    if (perPage === size) return false;
    const url = new URL(window.location.href);
    const previous = Math.max(1, Number(url.searchParams.get('page')) || 1);
    const page = Math.min(100000, Math.floor((previous - 1) * perPage / size) + 1);
    if (size === 5) url.searchParams.set('per_halaman', '5');
    else url.searchParams.delete('per_halaman');
    if (page > 1) url.searchParams.set('page', String(page));
    else url.searchParams.delete('page');
    window.location.replace(url.href);
    return true;
  }
  if (syncPageSize()) return;
  media.addEventListener('change', syncPageSize);
  const filter = panel.querySelector('.activity-filter');
  const toggle = filter.querySelector('.activity-filter-toggle');
  toggle.addEventListener('click', () => {
    const open = filter.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
  });
  const rows = [...panel.querySelectorAll('.activity-row-toggle')];
  function setRow(button, open) {
    button.setAttribute('aria-expanded', String(open));
    button.closest('tr').classList.toggle('is-open', open);
  }
  rows.forEach(button => {
    button.addEventListener('click', () => {
      const open = button.getAttribute('aria-expanded') !== 'true';
      rows.forEach(other => setRow(other, other === button && open));
    });
  });
  panel.classList.add('activity-enhanced');
  if (media.matches && window.location.hash === '#activity-list') {
    window.addEventListener('load', () => {
      document.getElementById('activity-list')?.scrollIntoView({block:'start'});
    }, {once:true});
  }
})();

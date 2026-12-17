/* Presentation only. The clock is informational, never used to validate attendance. */
(function () {
  'use strict';
  const clock = document.querySelector('[data-s17-clock]');
  if (clock) {
    try {
      const formatter = new Intl.DateTimeFormat('en-GB', {timeZone:'Asia/Jakarta', hour:'2-digit', minute:'2-digit', hourCycle:'h23'});
      const updateClock = () => { clock.textContent = formatter.format(new Date()) + ' WIB'; };
      updateClock(); setInterval(updateClock, 15000);
      document.addEventListener('visibilitychange', () => { if (!document.hidden) updateClock(); });
    } catch (_) { clock.closest('.s17-top-clock').hidden = true; }
  }
  const sidebar = document.getElementById('sidebar');
  const menu = document.querySelector('[data-toggle-menu]');
  const backdrop = document.querySelector('[data-s17-menu-backdrop]');
  if (!sidebar || !menu || !backdrop) return;
  const mobile = window.matchMedia('(max-width: 720px)');
  const sync = () => {
    const open = mobile.matches && sidebar.classList.contains('open');
    backdrop.hidden = !open;
    menu.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
    sidebar.inert = mobile.matches && !open;
  };
  const close = (focus) => {
    sidebar.classList.remove('open'); sync();
    if (focus && mobile.matches) menu.focus({preventScroll:true});
  };
  // app.js remains the owner of the menu toggle. Observe its result, don't toggle twice.
  new MutationObserver(sync).observe(sidebar, {attributes:true, attributeFilter:['class']});
  backdrop.addEventListener('click', () => close(true));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && mobile.matches && sidebar.classList.contains('open') && !document.querySelector('dialog[open], #simpkl-dialog-v48:not([hidden])')) close(true);
  });
  sidebar.addEventListener('click', event => { if (mobile.matches && event.target.closest('a.nav-link')) close(false); });
  const onResize = () => { if (!mobile.matches) close(false); else sync(); };
  if (mobile.addEventListener) mobile.addEventListener('change', onResize); else mobile.addListener(onResize);
  sync();
  const active = sidebar.querySelector('.nav-list .nav-link.active');
  const list = sidebar.querySelector('.nav-list');
  if (active && list) {
    const a = active.getBoundingClientRect(), b = list.getBoundingClientRect();
    if (a.bottom > b.bottom) list.scrollTop += a.bottom - b.bottom + 8;
  }
})();

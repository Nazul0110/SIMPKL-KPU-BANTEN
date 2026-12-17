(function () {
  'use strict';
  document.querySelectorAll('[data-activity-confirm]').forEach(button => {
    const dialog = button.form.querySelector('dialog');
    if (!dialog) return;
    button.addEventListener('click', () => dialog.showModal());
    dialog.querySelector('[data-activity-cancel]').addEventListener('click', () => dialog.close());
  });
  const history = document.getElementById('act-wa-history');
  const refresh = document.getElementById('act-wa-refresh');
  const notice = document.getElementById('act-wa-notice');
  const token = document.querySelector('meta[name="csrf-token"]')?.content;
  if (!history || !refresh || !token) return;
  const rows = [...history.querySelectorAll('[data-receipt-key]')];
  const keys = rows.map(row => row.dataset.receiptKey);
  const style = {pending:'is-pending',sent:'is-ok',delivered:'is-ok',read:'is-ok',failed:'is-error'};
  let timer, busy = false, stopped = false;
  function schedule(delay) {
    clearTimeout(timer);
    if (!stopped && !document.hidden && !busy && !history.dataset.statusFilter && keys.length) timer = setTimeout(() => update(false), delay);
  }
  async function update(manual) {
    if (busy || stopped || !keys.length) return;
    clearTimeout(timer);
    busy = true;
    refresh.disabled = true;
    let next = 15000;
    const abort = new AbortController();
    const timeout = setTimeout(() => abort.abort(), 25000);
    try {
      const response = await fetch(history.dataset.receiptUrl, {
        method:'POST', credentials:'same-origin', cache:'no-store', redirect:'error', signal:abort.signal,
        headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},
        body:JSON.stringify({archive:history.dataset.archive === '1',keys})
      });
      if ([401,403,419].includes(response.status)) { stopped = true; throw new Error(); }
      if (!response.ok) throw new Error();
      const data = await response.json();
      if (!data.statuses || typeof data.statuses !== 'object') throw new Error();
      if (manual && history.dataset.statusFilter) { location.reload(); return; }
      rows.forEach(row => {
        const status = data.statuses[row.dataset.receiptKey];
        if (!status || !Object.prototype.hasOwnProperty.call(style,status.class) || typeof status.label !== 'string') return;
        row.className = 'activity-status ' + style[status.class];
        row.textContent = status.label;
        const reason = row.parentElement.querySelector('.activity-receipt-reason');
        if (reason) { reason.textContent = typeof status.reason === 'string' ? status.reason : ''; reason.hidden = !reason.textContent; }
      });
      notice.hidden = true;
    } catch (_) {
      next = 30000;
      if (manual || stopped) { notice.textContent = stopped ? 'Sesi telah berakhir. Muat ulang halaman.' : 'Status belum dapat diperbarui. Coba kembali.'; notice.hidden = false; }
    } finally {
      clearTimeout(timeout); busy = false; refresh.disabled = stopped; schedule(next);
    }
  }
  refresh.addEventListener('click', () => update(true));
  document.addEventListener('visibilitychange', () => schedule(0));
  window.addEventListener('pagehide', () => { stopped = true; clearTimeout(timer); });
  window.addEventListener('pageshow', event => { if (event.persisted) { stopped = false; schedule(0); } });
  schedule(1000);
})();

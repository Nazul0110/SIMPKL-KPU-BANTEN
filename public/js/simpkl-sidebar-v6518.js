(function () {
  'use strict';
  const nav = document.querySelector('[data-s18-endpoint]');
  if (!nav) return;
  const nodes = Array.from(nav.querySelectorAll('[data-s18-count]'));
  const dot = nav.querySelector('[data-s18-connection]');
  const labels = {applications:'menunggu verifikasi', leave:'menunggu keputusan', certificates:'belum diterbitkan', whatsapp:'pesan gagal', monitoring:'absensi masuk baru'};
  const monitoring = nav.querySelector('[data-s18-count="monitoring"]');
  const seenKey = 'simpkl.monitoring.reviewed.v827.' + nav.dataset.awAccount;
  let snapshot = null, memory = null;
  const valid = value => value && /^\d{4}-\d{2}-\d{2}$/.test(value.date) && Array.isArray(value.entry_ids) && value.entry_ids.every(id => typeof id === 'string' && /^\d+$/.test(id));
  function readSeen() {
    try { const value = JSON.parse(localStorage.getItem(seenKey)); return valid(value) ? value : memory; }
    catch (_) { return memory; }
  }
  function showMonitoring() {
    if (!monitoring || !valid(snapshot)) return;
    const old = readSeen();
    const seen = new Set(old?.date === snapshot.date ? old.entry_ids : []);
    const n = new Set(snapshot.entry_ids.filter(id => !seen.has(id))).size;
    monitoring.hidden = n === 0;
    monitoring.textContent = n > 99 ? '99+' : String(n);
    monitoring.title = `${n} absensi masuk baru`;
    monitoring.setAttribute('aria-label', monitoring.title);
  }
  document.addEventListener('simpkl:attendance-reviewed', event => {
    if (!valid(event.detail) || document.hidden) return;
    const old = readSeen();
    const current = event.detail;
    memory = {date:current.date, entry_ids:[...new Set([...(old?.date === current.date ? old.entry_ids : []), ...current.entry_ids])]};
    try { localStorage.setItem(seenKey, JSON.stringify(memory)); } catch (_) {}
    if (!snapshot || snapshot.date !== current.date) snapshot = current;
    showMonitoring();
  });
  window.addEventListener('storage', event => { if (event.key === seenKey) showMonitoring(); });
  let timer, running = false, stopped = false, last = 0;
  function schedule(delay) { clearTimeout(timer); if (!stopped && !document.hidden) timer = setTimeout(update, delay); }
  async function update() {
    if (stopped || running || document.hidden) return;
    if (Date.now() - last < 5000) { schedule(5000); return; }
    running = true; last = Date.now();
    const abort = new AbortController();
    const timeout = setTimeout(() => abort.abort(), 12000);
    try {
      const res = await fetch(nav.dataset.s18Endpoint, {credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}, signal:abort.signal});
      if ([401,403,419].includes(res.status) || res.redirected) { stopped = true; return; }
      if (!res.ok) throw new Error('unavailable');
      const data = await res.json();
      if (valid(data.attendance)) { snapshot = data.attendance; showMonitoring(); }
      for (const node of nodes) {
        const key = node.dataset.s18Count, n = data.counts?.[key];
        if (key === 'monitoring') continue;
        if (!Number.isSafeInteger(n) || n < 0) continue;
        node.hidden = n === 0;
        node.textContent = n > 99 ? '99+' : String(n);
        node.title = `${n} ${labels[key]}`;
        node.setAttribute('aria-label', node.title);
      }
      if (dot) dot.hidden = data.connection !== 'disconnected';
    } catch (_) {
      // Keep last known counts; do not invent zero on a transient failure.
    } finally { clearTimeout(timeout); running = false; schedule(30000); }
  }
  document.addEventListener('visibilitychange', () => { clearTimeout(timer); if (!document.hidden) update(); });
  window.addEventListener('pageshow', e => { if (e.persisted) update(); });
  update();
})();

(() => {
    'use strict';
    const root = document.querySelector('[data-aw81]');
    if (!root) return;
    const find = name => root.querySelector(`[data-aw-${name}]`);
    const list = find('list'), dialog = find('dialog'), large = find('large');
    const dateInput = find('date-input'), search = find('search'), filter = find('filter');
    const interval = 180000, pageSize = 12;
    let rows = [], page = 1, selected = '', shownDate = '', today = '', holiday = false, ready = false;
    let timer, controller, sequence = 0, expiry = 0, lastAttempt = 0, stopped = false, opened = null;
    const make = (tag, css, text) => { const el = document.createElement(tag); if (css) el.className = css; if (text !== undefined) el.textContent = text; return el; };
    const note = (message, error = false) => { find('status').textContent = message; find('status').toggleAttribute('data-error', error); };
    function safeUrl(value) { const u = new URL(value, location.href); if (u.origin !== location.origin) throw Error('Invalid URL'); return u; }
    function photoUrl(item) { const u = safeUrl(item.photo); u.searchParams.set('rev', item.revision); return u.href; }
    function closePhoto() { if (dialog.open) dialog.close(); large.removeAttribute('src'); opened = null; }
    function showPhoto(item) {
        if (!dialog.showModal) return;
        opened = item; find('photo-title').textContent = item.name;
        find('photo-info').textContent = `${item.type === 'masuk' ? 'Absen Masuk' : 'Absen Pulang'} · ${item.time} WIB · ${shownDate}`;
        find('photo-error').hidden = true; large.hidden = false; large.alt = `Foto ${item.type} ${item.name}`; large.src = photoUrl(item); if (!dialog.open) dialog.showModal();
    }
    function evidence(item, type) {
        const node = make('div','aw81-evidence'), thumb = make('button','aw81-thumb'), meta = make('div');
        thumb.type = 'button'; thumb.disabled = !item?.photo;
        thumb.setAttribute('aria-label', item?.photo ? `Lihat foto ${type} ${item.name}` : `Foto ${type} tidak tersedia`);
        const fallback = make('span','', '—'); thumb.append(fallback);
        const hint = make('div','aw81-photo-hint', item ? (item.photo ? 'Lihat foto' : 'Foto tidak tersedia') : 'Tidak tercatat');
        if (item?.photo) {
            const img = make('img'); img.alt = `Foto ${type}`; img.loading = 'lazy'; img.decoding = 'async'; fallback.hidden = true;
            img.addEventListener('error', () => { img.hidden = true; fallback.hidden = false; thumb.disabled = true; hint.textContent = 'Foto tidak tersedia'; });
            img.src = photoUrl(item); thumb.append(img); thumb.addEventListener('click', () => showPhoto(item));
        }
        meta.append(make('div','aw81-evidence-label',type === 'masuk' ? 'Masuk' : 'Pulang'),make('div','aw81-time',item?.time || '—'),hint); node.append(thumb,meta); return node;
    }
    function render() {
        const term = search.value.trim().toLocaleLowerCase('id');
        const found = rows.filter(r => (filter.value === 'semua' || r.status === filter.value || r.extra === filter.value) && [r.name,r.program,r.institution].join(' ').toLocaleLowerCase('id').includes(term));
        const pages = Math.max(1,Math.ceil(found.length/pageSize)); page = Math.min(pages,Math.max(1,page));
        const start = (page-1)*pageSize, visible = found.slice(start,start+pageSize);
        list.replaceChildren(...visible.map(r => {
            const node = make('article','aw81-row'), identity = make('div','aw81-identity'), status = make('div','aw81-status');
            identity.append(make('div','aw81-name',r.name),make('div','aw81-institution',[r.program,r.institution].filter(Boolean).join(' · ')));
            status.dataset.tone = r.tone; status.append(make('span','',r.status)); if (r.extra) status.append(make('span','aw81-extra',r.extra));
            node.append(identity,evidence(r.masuk,'masuk'),evidence(r.pulang,'pulang'),status); return node;
        }));
        find('empty').hidden = !ready || found.length > 0;
        find('empty').textContent = holiday ? 'Hari libur. Tidak ada peserta terjadwal.' : rows.length ? 'Tidak ada peserta sesuai filter.' : 'Tidak ada peserta terjadwal pada tanggal ini.';
        find('footer').hidden = !found.length; find('range').textContent = `${start+1}–${start+visible.length} dari ${found.length} peserta`;
        find('page').textContent = `${page} / ${pages}`; find('prev').disabled = page <= 1; find('next').disabled = page >= pages;
    }
    function clearData() { closePhoto(); rows = []; ready = false; shownDate = ''; expiry = 0; root.querySelectorAll('[data-aw-count]').forEach(el => el.textContent = '—'); render(); }
    function schedule(delay = interval) { clearTimeout(timer); if (stopped || document.hidden) return; timer = setTimeout(load, Math.max(0,Math.min(delay, expiry ? expiry-performance.now() : Infinity))); }
    async function load() {
        if (stopped || document.hidden) return;
        clearTimeout(timer); if (controller) controller.abort();
        if (expiry && performance.now() >= expiry) clearData();
        const run = ++sequence, request = new AbortController(); controller = request; lastAttempt = performance.now(); find('refresh').disabled = true;
        const timeout = setTimeout(() => request.abort(),20000); let retry = interval;
        try {
            const url = safeUrl(root.dataset.endpoint); if (selected) url.searchParams.set('tanggal',selected);
            const response = await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:request.signal});
            if (run !== sequence) return;
            if (response.redirected || [401,403,419].includes(response.status)) { stopped = true; clearData(); note('Sesi berakhir. Muat ulang halaman.',true); return; }
            if (!response.ok) throw Error('HTTP error');
            const data = await response.json(); if (run !== sequence) return;
            if (!Array.isArray(data.participants) || !data.counts || !Number.isFinite(data.expires_in) || !Array.isArray(data.entry_ids)) throw Error('Invalid data');
            data.participants.forEach(r => [r.masuk,r.pulang].forEach(a => { if (a?.photo) photoUrl(a); }));
            if (opened && (shownDate !== data.date || !data.participants.some(r => [r.masuk,r.pulang].some(a => a?.id === opened.id && a.photo && photoUrl(a) === photoUrl(opened))))) closePhoto();
            today = data.today; dateInput.max = today; dateInput.value = data.date; shownDate = data.date; holiday = data.holiday;
            expiry = lastAttempt + data.expires_in*1000; if (expiry <= performance.now()) { clearData(); retry = 1000; return; }
            rows = data.participants; ready = true; find('date').textContent = data.date_label;
            Object.keys(data.counts).forEach(k => { const el = root.querySelector(`[data-aw-count="${k}"]`); if(el) el.textContent = data.counts[k]; });
            render(); note(`Terakhir: ${data.updated} WIB`);
            if (data.date === data.today) document.dispatchEvent(new CustomEvent('simpkl:attendance-reviewed',{detail:{date:data.date,entry_ids:data.entry_ids}}));
        } catch (error) { if (run === sequence) { retry = 30000; note(ready?'Pembaruan gagal. Data terakhir ditampilkan.':'Data belum dapat dimuat. Coba perbarui.',true); } }
        finally { clearTimeout(timeout); if (run === sequence) { controller = null; find('refresh').disabled = stopped; schedule(retry); } }
    }
    function selectDate(value) { selected = value; page = 1; clearData(); find('date').textContent = 'Memuat tanggal...'; load(); }
    dateInput.addEventListener('change',()=>selectDate(dateInput.value)); find('today').addEventListener('click',()=>selectDate(''));
    search.addEventListener('input',()=>{page=1;render();}); filter.addEventListener('change',()=>{page=1;render();});
    find('prev').addEventListener('click',()=>{page--;render();}); find('next').addEventListener('click',()=>{page++;render();}); find('refresh').addEventListener('click',load);
    find('close').addEventListener('click',closePhoto); dialog.addEventListener('close',()=>{large.removeAttribute('src');opened=null;}); large.addEventListener('error',()=>{large.hidden=true;find('photo-error').hidden=false;});
    const full = find('full'); if(document.fullscreenEnabled && root.requestFullscreen){full.hidden=false;full.addEventListener('click',async()=>{try{if(document.fullscreenElement===root)await document.exitFullscreen();else await root.requestFullscreen();}catch{note('Layar penuh tidak tersedia.',true);}});document.addEventListener('fullscreenchange',()=>{find('full-label').textContent=document.fullscreenElement===root?'Keluar layar penuh':'Layar penuh';});}
    document.addEventListener('visibilitychange',()=>{clearTimeout(timer);if(!document.hidden){if(!ready||performance.now()>=expiry||performance.now()-lastAttempt>=interval)load();else schedule(interval-(performance.now()-lastAttempt));}});
    window.addEventListener('pageshow',e=>{if(e.persisted){clearData();load();}}); load();
})();

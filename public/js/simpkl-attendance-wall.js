(() => {
    'use strict';
    const root = document.querySelector('[data-aw81]');
    if (!root) return;
    const find = name => root.querySelector(`[data-aw-${name}]`);
    const status = find('status'), dialog = find('dialog');
    const kinds = ['masuk', 'pulang'];
    const group = (name, kind) => root.querySelector(`[data-aw-${name}="${kind}"]`);
    const refresh = find('refresh'), full = find('full'), large = find('large');
    const interval = 180000, pageSize = 12;
    let events = [], page = 1, filter = 'semua', day = '', expiry = 0, lastAttempt = -Infinity;
    let timer = null, pending = false, stopped = false, ready = false, openId = null, openSource = null;
    const cards = new Map();
    let newIds = new Set(), retrySoon = false;
    const make = (tag, css, text) => {
        const el = document.createElement(tag);
        if (css) el.className = css;
        if (text !== undefined) el.textContent = text;
        return el;
    };
    const label = type => type === 'masuk' ? 'Masuk' : 'Pulang';
    function note(text, error = false) {
        status.textContent = text;
        status.toggleAttribute('data-error', error);
    }
    function safeUrl(value) {
        const url = new URL(value, location.href);
        if (url.origin !== location.origin) throw new Error('Invalid photo URL');
        return url.href;
    }
    function photoUrl(item) {
        const url = new URL(safeUrl(item.photo));
        url.searchParams.set('rev', item.revision);
        return url.href;
    }
    function closePhoto() {
        if (dialog.open) dialog.close();
        large.removeAttribute('src');
        openId = null;
        openSource = null;
    }
    function showPhoto(item) {
        if (!dialog.showModal) return;
        openId = item.id;
        openSource = photoUrl(item);
        find('photo-title').textContent = item.name;
        find('photo-info').textContent = `${label(item.type)} · ${item.time} WIB`;
        large.alt = `Foto ${label(item.type).toLowerCase()} ${item.name}`;
        large.src = openSource;
        if (!dialog.open) dialog.showModal();
    }
    function createCard(item) {
        const article = make('article', 'aw81-card');
        const button = make('button', 'aw81-image');
        button.type = 'button';
        button.setAttribute('aria-label', `Lihat foto ${label(item.type).toLowerCase()} ${item.name}`);
        const image = make('img');
        image.alt = `Foto ${label(item.type).toLowerCase()} ${item.name}`;
        image.loading = 'lazy'; image.decoding = 'async';
        const fallback = make('span', '', 'Foto tidak tersedia');
        fallback.hidden = true;
        image.addEventListener('error', () => { image.hidden = true; fallback.hidden = false; button.disabled = true; });
        image.addEventListener('load', () => { image.hidden = false; fallback.hidden = true; button.disabled = false; });
        button.addEventListener('click', () => showPhoto(item));
        image.src = photoUrl(item);
        button.append(image, fallback);
        const body = make('div', 'aw81-card-body');
        const name = make('div', 'aw81-name', item.name);
        const info = make('div', 'aw81-institution', [item.program, item.institution].filter(Boolean).join(' · '));
        const meta = make('div', 'aw81-card-meta');
        meta.append(make('span', `aw81-kind ${item.type}`, label(item.type)), make('span', '', `${item.time} WIB`));
        body.append(name, info, meta); article.append(button, body);
        return { article, signature: JSON.stringify(item), failed: () => button.disabled };
    }
    function render() {
        const activeKinds = filter === 'semua' ? kinds : [filter];
        const perGroup = filter === 'semua' ? pageSize / 2 : pageSize;
        const sets = Object.fromEntries(kinds.map(kind => [kind, events.filter(item => item.type === kind)]));
        const total = activeKinds.reduce((sum, kind) => sum + sets[kind].length, 0);
        const totalPages = Math.max(1, ...activeKinds.map(kind => Math.ceil(sets[kind].length / perGroup)));
        page = Math.min(Math.max(page, 1), totalPages);
        const from = (page - 1) * perGroup;
        const shown = Object.fromEntries(kinds.map(kind => [kind, activeKinds.includes(kind) ? sets[kind].slice(from, from + perGroup) : []]));
        const wanted = new Set(kinds.flatMap(kind => shown[kind].map(item => item.id)));
        for (const [id, card] of cards) {
            if (!wanted.has(id)) { card.article.remove(); cards.delete(id); }
        }
        for (const kind of kinds) {
            const grid = group('grid', kind), empty = group('empty', kind);
            group('group', kind).hidden = !ready || !activeKinds.includes(kind);
            group('count-group', kind).textContent = `${sets[kind].length} foto`;
            shown[kind].forEach((item, index) => {
                const previous = cards.get(item.id);
                if (!previous || previous.signature !== JSON.stringify(item)) {
                    const next = createCard(item);
                    if (previous) previous.article.replaceWith(next.article);
                    cards.set(item.id, next);
                }
                const node = cards.get(item.id).article;
                node.toggleAttribute('data-aw-new', newIds.has(item.id));
                if (grid.children[index] !== node) grid.insertBefore(node, grid.children[index] || null);
            });
            grid.hidden = !shown[kind].length;
            empty.hidden = !ready || shown[kind].length > 0;
            empty.textContent = sets[kind].length ? `Tidak ada foto absen ${kind} pada halaman ini.` : `Belum ada foto absen ${kind}.`;
        }
        const before = activeKinds.reduce((sum, kind) => sum + Math.min(from, sets[kind].length), 0);
        find('footer').hidden = !total;
        find('range').textContent = `${before + 1}–${before + wanted.size} dari ${total} foto`;
        find('page').textContent = `${page} / ${totalPages}`;
        find('prev').disabled = page <= 1;
        find('next').disabled = page >= totalPages;
    }
    function clearData() {
        closePhoto();
        events = []; newIds.clear(); page = 1; day = ''; expiry = 0; ready = false;
        root.querySelectorAll('[data-aw-count]').forEach(el => el.textContent = '—');
        find('date').textContent = '—'; render();
    }
    function expireIfNeeded() {
        if (expiry && performance.now() >= expiry) clearData();
    }
    function schedule() {
        clearTimeout(timer);
        if (stopped || document.hidden) return;
        const now = performance.now();
        const due = Math.min(lastAttempt + (retrySoon ? 30000 : interval), expiry || Infinity);
        timer = setTimeout(() => { expireIfNeeded(); load(); }, Math.max(0, due - now));
    }
    async function load(manual = false) {
        if (pending || stopped || document.hidden) return;
        expireIfNeeded();
        pending = true; retrySoon = false; refresh.disabled = true; lastAttempt = performance.now();
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(safeUrl(root.dataset.endpoint), { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' }, signal: controller.signal });
            if (response.redirected || [401, 403, 419].includes(response.status)) {
                stopped = true; clearData(); note('Sesi berakhir. Muat ulang halaman.', true); return;
            }
            if (!response.ok) throw new Error('HTTP error');
            const data = await response.json();
            if (!Array.isArray(data.events) || !data.counts || typeof data.date !== 'string' || !Number.isFinite(data.expires_in) || !Array.isArray(data.entry_ids) || !data.entry_ids.every(id => typeof id === 'string' && /^\d+$/.test(id))) throw new Error('Invalid data');
            data.events.forEach(item => photoUrl(item));
            if (day !== data.date) { clearData(); page = 1; }
            day = data.date;
            expiry = lastAttempt + Math.max(0, data.expires_in * 1000);
            if (performance.now() >= expiry) { clearData(); lastAttempt = performance.now() - interval + 1000; note('Memperbarui tanggal...'); return; }
            const previousIds = new Set(events.map(item => item.id));
            newIds = ready ? new Set(data.events.filter(item => !previousIds.has(item.id)).map(item => item.id)) : new Set();
            events = data.events; ready = true;
            if (openId && !events.some(item => item.id === openId && photoUrl(item) === openSource)) closePhoto();
            for (const [id, card] of cards) { if (card.failed()) { card.article.remove(); cards.delete(id); } }
            for (const key of ['active', 'masuk', 'pulang']) root.querySelector(`[data-aw-count="${key}"]`).textContent = String(data.counts[key]);
            find('date').textContent = data.date_label;
            render(); note(`Terakhir: ${data.updated} WIB`);
            if (!document.hidden) document.dispatchEvent(new CustomEvent('simpkl:attendance-reviewed', {detail:{date:day, entry_ids:data.entry_ids}}));
        } catch (error) {
            retrySoon = true;
            expireIfNeeded();
            note(ready ? 'Pembaruan gagal. Data terakhir ditampilkan.' : 'Data belum dapat dimuat. Coba perbarui.', true);
        } finally {
            clearTimeout(timeout); pending = false; refresh.disabled = stopped; schedule();
        }
    }
    refresh.addEventListener('click', () => load(true));
    root.querySelectorAll('[data-aw-filter]').forEach(button => button.addEventListener('click', () => {
        filter = button.dataset.awFilter; page = 1;
        root.querySelectorAll('[data-aw-filter]').forEach(el => el.setAttribute('aria-pressed', String(el === button)));
        render();
    }));
    find('prev').addEventListener('click', () => { page--; render(); });
    find('next').addEventListener('click', () => { page++; render(); });
    find('close').addEventListener('click', closePhoto);
    dialog.addEventListener('close', () => { large.removeAttribute('src'); openId = null; openSource = null; });
    if (document.fullscreenEnabled && root.requestFullscreen) {
        full.hidden = false;
        full.addEventListener('click', async () => {
            try { if (document.fullscreenElement === root) await document.exitFullscreen(); else await root.requestFullscreen(); }
            catch (_) { note('Layar penuh tidak tersedia.', true); }
        });
        document.addEventListener('fullscreenchange', () => { find('full-label').textContent = document.fullscreenElement === root ? 'Keluar layar penuh' : 'Layar penuh'; });
    }
    document.addEventListener('visibilitychange', () => {
        clearTimeout(timer);
        if (!document.hidden) { expireIfNeeded(); if (!ready || performance.now() - lastAttempt >= interval) load(); else schedule(); }
    });
    window.addEventListener('pageshow', event => { if (event.persisted) { clearData(); load(); } });
    load();
})();

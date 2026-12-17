(() => {
    'use strict';
    const media = matchMedia('(max-width: 900px)');
    const meta = document.querySelector('meta[name="simpkl-list-mode"]');
    const mode = () => media.matches ? '5' : 'desktop';
    if (meta) {
        const current = meta.content === 'mobile' ? '5' : 'desktop';
        if (current !== mode() && meta.dataset.protect !== '1') {
            const url = new URL(location.href);
            url.searchParams.set('per_halaman', mode());
            ['page','magang_page','pkl_page'].forEach(key => url.searchParams.delete(key));
            url.hash = '';
            location.replace(url.href);
            return;
        }
        document.addEventListener('click', event => {
            const a = event.target.closest('a[href]');
            if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
            const url = new URL(a.href, location.href);
            if (url.origin !== location.origin || url.pathname !== location.pathname || url.searchParams.has('ekspor') || url.searchParams.has('format')) return;
            if (url.hash && url.search === location.search) return;
            url.searchParams.set('per_halaman', mode());
            a.href = url.href;
        }, true);
        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'get') return;
            const url = new URL(form.action, location.href);
            if (url.origin !== location.origin || url.pathname !== location.pathname) return;
            let input = form.querySelector('input[name="per_halaman"]');
            if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = 'per_halaman'; form.append(input); }
            input.value = mode();
        }, true);
        const anchor = /^#list-(page|magang_page|pkl_page)$/.test(location.hash) ? document.getElementById(location.hash.slice(1)) : null;
        if (anchor && media.matches) {
            const section = anchor.closest('.panel,.rp22-panel,.da21-panel') || anchor;
            requestAnimationFrame(() => section.scrollIntoView({block:'start'}));
        }
    }
    const compactTables = root => {
        root.querySelectorAll('table[data-rl-table]:not(.rl-enhanced)').forEach(table => {
            const headings = Array.from(table.tHead?.rows[0]?.cells || []).map(cell => cell.textContent.trim());
            if (!headings.length) return;
            Array.from(table.tBodies).forEach(body => Array.from(body.rows).forEach(row => {
                const cells = Array.from(row.cells);
                if (cells.length === 1) return;
                const extra = [];
                cells.forEach((cell, index) => {
                    const label = headings[index] || '';
                    cell.dataset.rlLabel = label;
                    if (/^(Tindakan|Status \/ Keputusan)$/.test(label) || (!label && index === cells.length - 1)) cell.classList.add('rl-action');
                    if (/Alasan|Keterangan|Catatan|Laporan Harian|Status \/ Kegiatan/.test(label)) cell.classList.add('rl-wide');
                    if (index > 0 && /^(NIS\/NIM|Periode|Target Pulang|Pulang Wajib|Terlambat|Telat \(mnt\)|Hari Kerja|Hadir|Izin|Sakit|Alpa|Hari)$/.test(label) && !cell.querySelector('form,input,button,textarea,select,a,details')) {cell.classList.add('rl-extra');extra.push(cell);}
                });
                if (extra.length) {
                    const toggle = document.createElement('button');
                    toggle.type = 'button'; toggle.className = 'rl-detail-toggle'; toggle.textContent = 'Rincian'; toggle.setAttribute('aria-expanded','false');
                    toggle.addEventListener('click', () => {const open = row.classList.toggle('rl-open');toggle.setAttribute('aria-expanded', String(open));toggle.textContent = open ? 'Tutup' : 'Rincian';});
                    cells[0].prepend(toggle);
                }
            }));
            table.classList.add('rl-enhanced');
        });
    };
    compactTables(document);
    document.querySelectorAll('form.p20-filter,form.da21-filter,form.rp22-filter').forEach((form, i) => {
        if (form.querySelector('input[type=password],input[type=file]')) return;
        const toggle = document.createElement('button'); toggle.type='button'; toggle.className='rl-filter-toggle';
        if (!form.id) form.id='rl-filter-'+i;
        toggle.setAttribute('aria-controls',form.id);
        function set(open){form.classList.toggle('rl-filter-collapsed',!open);toggle.setAttribute('aria-expanded',String(open));toggle.textContent=open?'Tutup Filter ↑':'Filter dan Pencarian ↓';}
        const active = [...new URL(location.href).searchParams].some(([key,value])=>['cari','jenis','akun','periode','kondisi','tanggal'].includes(key)&&value&&value!=='semua');
        set(active); toggle.addEventListener('click',()=>set(form.classList.contains('rl-filter-collapsed')));form.before(toggle);
    });
    document.querySelectorAll('[data-rl-local]').forEach(root => {
        const rows = Array.from(root.querySelectorAll(root.dataset.rlItems));
        const size = Number(root.dataset.rlLocal);
        const pages = Math.ceil(rows.length / size);
        if (pages <= 1) return;
        let page = 1;
        const nav = document.createElement('div');nav.className='rl-pagination rl-local-nav';
        const count = document.createElement('span');count.className='rl-count';
        const buttons = document.createElement('nav');buttons.className='rl-pages';buttons.setAttribute('aria-label','Navigasi daftar');
        nav.append(count,buttons);root.after(nav);
        function render(scroll=false) {
            rows.forEach((row,index)=>row.classList.toggle('rl-local-hidden', index < (page-1)*size || index >= page*size));
            count.textContent=`${(page-1)*size+1}–${Math.min(page*size,rows.length)} dari ${rows.length}`;
            buttons.replaceChildren();
            const make=(label,target,disabled,aria)=>{const b=document.createElement('button');b.type='button';b.textContent=label;b.disabled=disabled;b.setAttribute('aria-label',aria);b.addEventListener('click',()=>{page=target;render(true);});return b;};
            buttons.append(make('‹',page-1,page===1,'Halaman sebelumnya'));
            const start=Math.max(1,Math.min(page-1,pages-2));
            for(let i=start;i<=Math.min(pages,start+2);i++){
                if(i===page){const s=document.createElement('span');s.className='rl-current';s.setAttribute('aria-current','page');s.textContent=i;buttons.append(s);}
                else buttons.append(make(String(i),i,false,'Halaman '+i));
            }
            buttons.append(make('›',page+1,page===pages,'Halaman berikutnya'));
            if(scroll) root.scrollIntoView({block:'start'});
        }
        render();
    });
    if (document.querySelector('[data-attendance-live]')) {
        const root=document.querySelector('.main-content');
        if(root) new MutationObserver(()=>compactTables(root)).observe(root,{childList:true,subtree:true});
    }
})();

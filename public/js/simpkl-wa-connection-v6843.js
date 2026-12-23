(() => {
  'use strict';
  const badge=document.getElementById('wa659-connection');
  if(!badge)return;
  const note=document.getElementById('wa659-note'),button=document.getElementById('wa654-open'),profile=document.getElementById('wa655-open'),select=document.getElementById('wa43-number'),expired=document.getElementById('wa6843-expired');
  const labels={DISCONNECTING:['Memutuskan koneksi','Sistem sedang memverifikasi pemutusan nomor.'],PAIRING:['Menghubungkan','Penautan sedang berlangsung.'],WORKING:['Terhubung',''],STARTING:['Menghubungkan','Koneksi sedang disiapkan.'],STOPPED:['Tidak terhubung','Hubungkan nomor jika diperlukan.'],FAILED:['Koneksi terganggu','Sistem akan memeriksa kembali secara otomatis.'],SCAN_QR:['Perlu penautan','Klik Hubungkan Nomor untuk memindai QR.'],SCAN_QR_CODE:['Perlu penautan','Klik Hubungkan Nomor untuk memindai QR.'],OFFLINE:['Layanan tidak tersedia','Pastikan layanan WhatsApp aktif.'],MISMATCH:['Koneksi terganggu','Akun tertaut belum sesuai dengan pengaturan. Putuskan koneksi sebelum menautkan ulang.'],UNVERIFIED:['Perlu verifikasi','Akun aktif, tetapi identitas nomor belum terverifikasi. Jika baru selesai menautkan, tunggu pemeriksaan berikutnya.'],MISSING:['Belum terhubung','Klik Hubungkan Nomor.'],UNCONFIGURED:['Belum terhubung','Hubungkan nomor WhatsApp.'],PASSKEY_REQUIRED:['Perlu verifikasi','Selesaikan verifikasi WhatsApp.'],PASSKEY_CONFIRMATION_REQUIRED:['Perlu verifikasi','Selesaikan verifikasi WhatsApp.']};
  const problems={
  "UNCONFIGURED": [
    "Belum disiapkan",
    "Pengaturan pengiriman belum lengkap. Hubungi pengelola sistem untuk mengaktifkan layanan."
  ],
  "INVALID_KEY": [
    "Perlu diperiksa",
    "Pengaturan akses belum sesuai. Minta pengelola sistem memeriksa akses layanan."
  ],
  "HASHED_KEY": [
    "Perlu diperiksa",
    "Pengaturan akses belum sesuai. Minta pengelola sistem memeriksa akses layanan."
  ],
  "LOCAL_FILE_ERROR": [
    "Belum siap",
    "Konfigurasi pengiriman tidak dapat dibaca. Hubungi pengelola sistem."
  ],
  "INVALID_URL": [
    "Alamat tidak sesuai",
    "Minta pengelola sistem memeriksa alamat layanan pesan."
  ],
  "HTTPS_REQUIRED": [
    "Koneksi tidak aman",
    "Minta pengelola sistem mengaktifkan koneksi aman ke layanan pesan."
  ],
  "INVALID_SESSION": [
    "Perlu diperiksa",
    "Pengaturan akun pengirim belum sesuai. Hubungi pengelola sistem."
  ],
  "SESSION_CONFLICT": [
    "Akun berbeda",
    "Akun pengirim berbeda dari pengaturan yang tersimpan. Minta pengelola memeriksanya."
  ],
  "AUTH_FAILED": [
    "Akses ditolak",
    "Layanan menolak akses. Hubungi pengelola sistem sebelum menautkan ulang nomor."
  ],
  "REDIRECT": [
    "Alamat berubah",
    "Alamat layanan dialihkan. Minta pengelola memeriksa tujuan pengiriman."
  ],
  "BAD_ENDPOINT": [
    "Tidak tersedia",
    "Alamat layanan pesan belum sesuai. Hubungi pengelola sistem."
  ],
  "RATE_LIMIT": [
    "Coba lagi nanti",
    "Terlalu banyak pemeriksaan. Tunggu sebentar lalu periksa kembali."
  ],
  "INVALID_RESPONSE": [
    "Belum terverifikasi",
    "Hasil pemeriksaan belum dapat dibaca. Coba lagi nanti."
  ],
  "SERVER_ERROR": [
    "Sedang terganggu",
    "Layanan pesan sedang mengalami gangguan. Silakan periksa kembali nanti."
  ],
  "UNAVAILABLE": [
    "Tidak terjangkau",
    "Layanan pesan belum merespons. Periksa kembali sebelum menautkan ulang nomor."
  ]
};
  const gateways={READY:'Tersedia',...Object.fromEntries(Object.entries(problems).map(([key,value])=>[key,value[0]]))};
  const check=document.getElementById('wa853-test');
  const stamp=document.getElementById('wa853-time');
  function control(){
    if(!check)return;
    check.disabled=busy||ended||submitting;
    check.setAttribute('aria-busy',String(busy));
    check.querySelector('span').textContent=busy?'Memeriksa…':'Periksa koneksi';
  }
  function checked(ok){
    if(!stamp)return;
    const when=new Date().toLocaleTimeString('id-ID',{timeZone:'Asia/Jakarta',hour:'2-digit',minute:'2-digit',second:'2-digit'})+' WIB';
    stamp.textContent=ended?'Silakan masuk kembali.':(ok?'Diperiksa pukul ':'Pemeriksaan tertunda sejak ')+when;
  }
  function describe(data,actual,saved){
    if(Object.hasOwn(problems,data.gateway))return problems[data.gateway];
    if(data.state==='FAILED')return ['Koneksi terputus','Periksa perangkat tertaut di WhatsApp. Tautkan kembali nomor jika diperlukan.'];
    if(data.state==='UNVERIFIED'&&actual&&!saved&&data.enabled===true)return ['Perlu konfirmasi','Nonaktifkan notifikasi otomatis lalu simpan pengaturan. Buka Hubungkan Nomor untuk menyetujui nomor yang ditemukan.'];
    if(data.state==='UNVERIFIED'&&actual&&!saved)return ['Perlu konfirmasi','WhatsApp sudah aktif. Klik Hubungkan Nomor untuk memeriksa dan menyetujui nomor yang ditemukan.'];
    if(data.state==='MISSING')return ['Belum terhubung','Pilih Hubungkan Nomor untuk menautkan akun pengirim.'];
    if(data.state==='STOPPED')return ['Tidak terhubung','Pilih Hubungkan Nomor untuk menyambungkan kembali akun pengirim.'];
    if(data.state==='SCAN_QR_CODE'||data.state==='SCAN_QR')return ['Perlu penautan','Buka Hubungkan Nomor, lalu pindai QR atau gunakan kode penautan.'];
    if(data.state==='MISMATCH')return ['Nomor berbeda','Nomor aktif dan nomor pengirim tersimpan berbeda. Cocokkan nomor pada ponsel dengan data pengirim sebelum mengganti nomor.'];
    if(data.state==='UNKNOWN')return ['Status belum dikenali','Status akun belum dapat dipastikan. Periksa kembali atau hubungi pengelola.'];
    return labels[data.state]||['Belum terpantau','Status koneksi belum tersedia.'];
  }
  const schedulers={ACTIVE:'Berjalan',STALE:'Perlu diperiksa',UNKNOWN:'Belum terpantau'};
  let timer=null,busy=false,ended=false,submitting=false,active=badge.dataset.disconnect==='1',lastDisconnect=active;
  let failures=0,checking=true,generation=0,request=null,profileAt=0,profileNumber='',profileBusy=false,profileRequest=null;
  const enabledBox=document.getElementById('wa43-enabled');
  let enabledDirty=false;
  enabledBox?.addEventListener('change',()=>{enabledDirty=true;});
  const paused=()=>document.hidden||!!document.querySelector('dialog[open]')||submitting;
  function update(key,label,ok){const el=document.querySelector('[data-wa6523="'+key+'"]');if(el){el.textContent=label;el.dataset.ok=ok===null?'pending':ok?'1':'0';}}
  function show(data){
    const pair=typeof data.pair_token==='string'?data.pair_token:'';
    const saved=data.saved_number||'',actual=data.actual_number||'';
    const changed=saved!==badge.dataset.number;
    if(changed){clearProfile();profileAt=0;}
    const disconnecting=data.disconnect_pending===true;
    active=!!pair||disconnecting;
    const dialog=document.getElementById('wa654-pair');
    if(dialog)dialog.dataset.current=data.pending_number||saved;
    const get=id=>document.getElementById(id);
    get('wa710-cancel-token').value=pair;
    get('wa710-disconnect-token').value=pair;
    get('wa710-saved').value=saved;
    get('wa710-actual').value=actual;
    get('wa710-cancel-open').hidden=!pair;
    get('wa6523-open').hidden=!(saved||actual||pair||data.has_session);
    get('wa710-disconnect-number').textContent=actual||saved?'+'+(actual||saved):'Koneksi WhatsApp';
    const connected=data.state==='WORKING'&&data.connected===true&&data.gateway==='READY';
    if(data.gateway==='CHECKING'&&!active){badge.dataset.number=saved;if(enabledBox&&!enabledDirty)enabledBox.checked=data.enabled===true;update('enabled',data.enabled===true?'Aktif':'Nonaktif',data.enabled===true?true:null);update('scheduler',schedulers[data.scheduler]||'Belum terpantau',data.scheduler==='ACTIVE'?true:data.scheduler==='STALE'?false:null);uncertain();return;}
    failures=0;checking=data.gateway==='CHECKING';
    const [label,detail]=describe(data,actual,saved);
    badge.textContent=connected?'Terhubung':(data.state==='WORKING'?'Belum terpantau':label);
    badge.classList.remove('wa839-checking');badge.classList.toggle('wa41-online',connected);badge.classList.toggle('wa41-offline',!connected);
    if(note){
      note.textContent=connected?'':(detail||'Status koneksi belum terkonfirmasi.');
      note.dataset.problem=String(data.gateway!=='READY'||['FAILED','MISMATCH','UNKNOWN'].includes(data.state));
      note.hidden=connected;
    }
    if(button){button.textContent=connected?'Ganti Nomor':'Hubungkan Nomor';button.disabled=disconnecting||!!pair||data.gateway!=='READY'||['UNKNOWN','STARTING'].includes(data.state)||(data.enabled===true&&!connected);
      button.title=button.disabled?detail:'';
      if(data.enabled===true&&!connected&&data.gateway==='READY'&&!pair&&!disconnecting&&note&&!['STARTING','UNKNOWN','UNVERIFIED','MISMATCH'].includes(data.state)){
        note.textContent='Untuk menautkan ulang, nonaktifkan notifikasi otomatis dan simpan pengaturan dahulu. '+detail;
      }}
    get('wa6523-open').disabled=data.gateway!=='READY'||disconnecting;
    if(profile)profile.disabled=!connected;
    if(select){const option=Array.from(select.options).find(o=>o.value===badge.dataset.session);if(option)option.textContent=saved?'+'+saved+(connected?'':' — terakhir tersimpan'):'Belum terhubung';}
    const profileNumberEl=get('wa711-profile-number'),profileName=get('wa711-profile-name');
    if(profileNumberEl)profileNumberEl.textContent=saved?'+'+saved+(connected?'':' — terakhir tersimpan'):'Belum terhubung';
    if(profileName&&(!connected||changed||profileNumber!==saved))profileName.textContent=connected?(data.display_name||'WhatsApp'):'WhatsApp';
    const profileInput=document.querySelector('[name="profile_number"]');if(profileInput)profileInput.value=saved;
    if(!connected||changed)clearProfile();
    badge.dataset.number=saved;
    if(lastDisconnect&&!disconnecting&&note&&data.gateway==='READY'){
      note.textContent=!saved&&!actual?'Nomor pengirim tidak lagi tersimpan. Periksa status layanan sebelum menghubungkan kembali.':'Pemutusan belum terkonfirmasi. Periksa status dan putuskan kembali jika diperlukan.';
      if(data.reconciliation==='DISCONNECTED')note.textContent='Nomor WhatsApp telah diputuskan. Notifikasi otomatis nonaktif.';
      note.hidden=false;
      const result=get('wa711-result');if(result)result.hidden=true;
    }
    lastDisconnect=disconnecting;
    if(enabledBox&&!enabledDirty)enabledBox.checked=data.enabled===true;
    update('enabled',data.enabled===true?'Aktif':'Nonaktif',data.enabled===true?true:null);
    update('gateway',gateways[data.gateway]||'Belum terpantau',data.gateway==='READY');
    update('number',connected?'Terhubung':(data.gateway!=='READY'?'Belum diperiksa':label),data.gateway==='READY'?connected:null);
    update('scheduler',schedulers[data.scheduler]||'Belum terpantau',data.scheduler==='ACTIVE'?true:data.scheduler==='STALE'?false:null);
    if(note && connected && data.enabled===true && data.scheduler!=='ACTIVE'){
      note.hidden=false;
      note.dataset.problem='true';
      note.textContent='Nomor terhubung. Pengiriman terjadwal belum terkonfirmasi. Minta pengelola sistem memeriksanya.';
    }
  }
  function clearProfile(){const avatar=document.querySelector('.wa655-avatar');const image=avatar?.querySelector('img'),svg=avatar?.querySelector('svg');if(image){image.onload=null;image.onerror=null;image.hidden=true;image.removeAttribute('src');}if(svg)svg.removeAttribute('hidden');profileNumber='';profileAt=0;}
  function uncertain(){
    failures++;checking=true;checked(false);
    badge.textContent=failures>=3?'Koneksi belum terpantau':'Memeriksa koneksi...';badge.classList.remove('wa41-online','wa41-offline');badge.classList.add('wa839-checking');
    if(note){note.textContent=failures>=3?'Layanan belum merespons. Pemeriksaan akan dilanjutkan otomatis. Tidak perlu menautkan ulang.':'Memeriksa ulang koneksi. Nomor terakhir tersimpan tetap dipertahankan.';note.hidden=false;}
    if(profile)profile.disabled=true;if(button)button.disabled=true;
    document.getElementById('wa6523-open').disabled=true;
    const n=document.getElementById('wa711-profile-number');if(n)n.textContent=badge.dataset.number?'+'+badge.dataset.number+' — terakhir tersimpan':'Belum terpantau';
    const o=select?.options[0];if(o)o.textContent=badge.dataset.number?'+'+badge.dataset.number+' — terakhir tersimpan':'Belum terpantau';
    for(const key of ['gateway','number','scheduler'])update(key,'Memeriksa',null);
  }
  async function loadProfile(number){
    if(!number||profileBusy||paused()||checking||Date.now()-profileAt<120000)return;
    profileBusy=true;profileAt=Date.now();const gen=generation;const ctl=new AbortController();profileRequest=ctl;
    const timeout=setTimeout(()=>ctl.abort(),25000);
    try{
      const url=new URL(badge.dataset.url,location.href);url.searchParams.set('profile','1');
      const response=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:ctl.signal});
      if(!response.ok||response.redirected)return;
      const data=await response.json();
      if(gen!==generation||paused()||checking||!badge.classList.contains('wa41-online')||badge.dataset.number!==number||data.number!==number)return;
      const name=document.getElementById('wa711-profile-name');if(name&&data.profile_name)name.textContent=data.profile_name;
      const avatar=document.querySelector('.wa655-avatar');
      if(avatar){
        const svg=avatar.querySelector('svg');let image=avatar.querySelector('img');
        if(!image){image=document.createElement('img');image.alt='Foto profil WhatsApp';image.referrerPolicy='no-referrer';image.hidden=true;avatar.appendChild(image);}
        const valid=()=>gen===generation&&badge.dataset.number===number&&badge.classList.contains('wa41-online');
        if(data.profile_picture){
          const show=()=>{if(!valid())return;image.hidden=false;if(svg)svg.setAttribute('hidden','');};
          image.onload=show;image.onerror=()=>{if(!valid())return;image.hidden=true;if(svg)svg.removeAttribute('hidden');};
          if(image.getAttribute('src')!==data.profile_picture){image.hidden=true;if(svg)svg.removeAttribute('hidden');image.src=data.profile_picture;}
          else if(image.complete&&image.naturalWidth>0)show();
        }else{image.onload=null;image.onerror=null;image.hidden=true;image.removeAttribute('src');if(svg)svg.removeAttribute('hidden');}
      }
      profileNumber=number;
    }catch(e){}finally{clearTimeout(timeout);profileBusy=false;profileRequest=null;}
  }
  function expire(){ended=true;uncertain();document.getElementById('wa710-cancel-open').disabled=true;if(expired)expired.hidden=false;if(note){note.textContent='Sesi admin perlu diperbarui.';note.hidden=false;}if(button)button.disabled=true;}
  function schedule(){clearTimeout(timer);if(!ended)timer=setTimeout(poll,checking?Math.min(30000,6000*Math.max(1,failures)):active?10000:20000);}
  async function poll(manual=false){
    if(ended||busy||(profileBusy&&!manual)){schedule();return;}
    if(paused()){schedule();return;}
    busy=true;control();
    const gen=generation;const controller=new AbortController();request=controller;const timeout=setTimeout(()=>controller.abort(),25000);
    try{
      const endpoint=new URL(badge.dataset.url,location.href);
      if(manual)endpoint.searchParams.set('probe','1');
      const response=await fetch(endpoint,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:controller.signal});
      if(paused()||gen!==generation)return;
      if(response.status===401||response.status===419||response.redirected){expire();return;}
      if(response.status===429){uncertain();return;}
      if(!response.ok)throw new Error('Status unavailable');
      const data=await response.json();
      if(!data||typeof data.connected!=='boolean'||typeof data.state!=='string'||typeof data.gateway!=='string'||!Object.hasOwn(data,'saved_number'))throw new Error('Invalid status');
      if(!paused()&&gen===generation){show(data);checked(!checking);if(!manual&&!checking&&data.state==='WORKING'&&data.connected===true&&data.gateway==='READY')loadProfile(data.saved_number);}
    }catch(e){if(!paused()&&gen===generation)uncertain();}
    finally{clearTimeout(timeout);busy=false;request=null;control();schedule();}
  }
  check?.addEventListener('click',()=>{
    if(ended||busy||paused())return;
    invalidate();
    poll(true);
  });
  document.addEventListener('submit',event=>{
    if(!event.target.matches('form[action]')||!new URL(event.target.action,location.href).pathname.startsWith('/admin/whatsapp/'))return;
    if(ended){event.preventDefault();if(expired){expired.hidden=false;expired.scrollIntoView({block:'nearest'});}return;}
    if(!event.defaultPrevented){submitting=true;clearTimeout(timer);setTimeout(()=>{submitting=false;schedule();},15000);}
  });
  document.addEventListener('visibilitychange',()=>{if(!document.hidden&&!ended&&!busy){clearTimeout(timer);poll();}});
  function invalidate(){generation++;request?.abort();profileRequest?.abort();clearTimeout(timer);}
  document.addEventListener('simpkl-wa-pair-open',invalidate);
  document.addEventListener('simpkl-wa-pair-closed',()=>{invalidate();active=true;checking=true;if(!busy&&!ended)poll();else schedule();});
  document.addEventListener('simpkl-wa-pair-connected',event=>{
    invalidate();checking=false;failures=0;profileAt=0;
    const number=event.detail?.number;
    if(number){if(number!==badge.dataset.number)clearProfile();badge.textContent='Terhubung';badge.classList.add('wa41-online');badge.classList.remove('wa41-offline','wa839-checking');badge.dataset.number=number;
      update('number','Terhubung',true);update('gateway','Tersedia',true);if(note){note.hidden=true;note.textContent='';}
      if(button){button.textContent='Ganti Nomor';button.disabled=false;}document.getElementById('wa6523-open').disabled=false;if(profile)profile.disabled=false;
      const n=document.getElementById('wa711-profile-number');if(n)n.textContent='+'+number;
      const p=document.querySelector('[name="profile_number"]');if(p)p.value=number;
      const option=select?.options[0];if(option)option.textContent='+'+number;
      document.getElementById('wa710-saved').value=number;document.getElementById('wa710-actual').value=number;
      document.getElementById('wa710-cancel-token').value='';document.getElementById('wa710-disconnect-token').value='';
      document.getElementById('wa710-cancel-open').hidden=true;document.getElementById('wa6523-open').hidden=false;
      document.getElementById('wa710-disconnect-number').textContent='+'+number;
    }
    active=true;if(!busy&&!ended){clearTimeout(timer);poll();}
  });
  poll();
})();

(() => {
  'use strict';
  const byId = id => document.getElementById(id);
  const host = byId('wm854');
  if (!host) return;
  const panel = byId('wa43-panel-manual');
  const search = byId('wm-search'), type = byId('wm-type'), status = byId('wm-status');
  const list = byId('wm-list'), count = byId('wm-count'), reset = byId('wm-reset');
  const prev = byId('wm-prev'), next = byId('wm-next'), pager = byId('wm-pager');
  const retry = byId('wm-retry'), form = byId('wm-form'), send = byId('wm-send');
  const recipient = byId('wa43-recipient'), proof = byId('wm-proof'), message = byId('wa43-manual-message');
  const confirm = byId('wm-confirm'), target = byId('wm-selected'), empty = byId('wm-empty');
  const expired = byId('wa6843-expired');
  const settings = byId('wa43-settings'), dirty = byId('wc854-dirty');
  let page = 1, sequence = 0, timer, request, loaded = false, sending = false;
  const preferences = [byId('wa43-enabled'), byId('wa655-contact'), byId('wa43-name')];
  const unsaved = el => el.type === 'checkbox' ? el.checked !== el.defaultChecked : el.value !== el.defaultValue;
  for (const control of preferences) {
    control.addEventListener('input', () => {dirty.hidden = !preferences.some(unsaved);});
  }
  settings.addEventListener('submit', () => {dirty.hidden = true;});
  const element = (tag, style, value) => {
    const node = document.createElement(tag);
    if (style) node.className = style;
    if (value != null) node.textContent = value;
    return node;
  };
  const canConfirm = () => !!recipient.value && !!proof.value && message.value.trim().length >= 3 && expired.hidden;
  function updateSend() {
    byId('wm-count-text').textContent = message.value.length + ' / 1.000';
    confirm.disabled = !canConfirm() || sending;
    send.disabled = sending || !canConfirm() || !confirm.checked;
  }
  function choose(person) {
    recipient.value = person?.id || '';
    proof.value = person?.proof || '';
    confirm.checked = false;
    target.hidden = !person;
    byId('wm-write').hidden = !person;
    empty.hidden = !!person;
    byId('wm-name').textContent = person?.nama || '';
    byId('wm-details').textContent = person ? [person.nomorInduk,person.instansi].filter(Boolean).join(' · ') : '';
    byId('wm-destination').textContent = person ? 'WhatsApp  ' + person.tujuan : '';
    list.querySelectorAll('input[type="radio"]').forEach(radio => {
      radio.checked = radio.value === recipient.value;
      radio.closest('label').classList.toggle('wm-picked', radio.checked);
    });
    updateSend();
  }
  function row(person) {
    const label = element('label','wm-row');
    const radio = element('input');
    radio.type = 'radio';
    radio.name = 'wm-participant';
    radio.value = person.id;
    radio.disabled = !person.proof;
    radio.addEventListener('change',()=>{if (radio.checked) choose(person);});
    const desc = element('span','wm-desc');
    const title = element('span','wm-title');
    title.append(element('strong','',person.nama),element('span',person.jenis==='PKL'?'wm-pkl':'wm-magang',person.jenis));
    desc.append(title,element('span','wm-sub',[person.nomorInduk,person.instansi].filter(Boolean).join(' · ')));
    label.append(radio, desc, element('span','wm-period'+(person.status==='Berlangsung' && person.proof?' is-running':''),person.proof?person.status:person.tujuan));
    return label;
  }
  function notice(headline, detail) {
    const box = element('div','wm-notice');
    box.append(element('strong','',headline), element('span','',detail));
    list.replaceChildren(box);
  }
  async function fetchPage(id) {
    const ctl = new AbortController();
    request = ctl;
    const timeout = setTimeout(()=>ctl.abort(),15000);
    const token = form.querySelector('input[name="_token"]').value;
    try {
      const res = await fetch(host.dataset.source, {
        method:'POST', credentials:'same-origin', cache:'no-store', signal:ctl.signal,
        headers:{'X-CSRF-TOKEN':token, Accept:'application/json','Content-Type':'application/json'},
        body:JSON.stringify({q:search.value.trim(), jenis:type.value, status:status.value, page})
      });
      if (sequence!==id) return;
      if (res.redirected || [401,403,419].includes(res.status)) {
        expired.hidden=false;
        count.textContent='Akses berakhir';
        notice('Silakan masuk kembali','Muat ulang halaman untuk memeriksa akses.');
        return;
      }
      if (res.status===429) throw new Error('limit');
      if (!res.ok) throw new Error('request');
      const data = await res.json();
      if (sequence!==id) return;
      if (!Array.isArray(data.items)) throw new Error('response');
      if (!data.items.length && page>1) {refresh(1);return;}
      count.textContent = data.total ? data.from + '–' + data.to + ' dari ' + data.total.toLocaleString('id-ID') + ' peserta' : '0 peserta';
      if (data.items.length) list.replaceChildren(...data.items.map(row));
      else if (!reset.disabled) notice('Peserta tidak ditemukan','Coba kata kunci lain atau atur ulang filter.');
      else notice('Belum ada penerima','Peserta yang menyetujui notifikasi WhatsApp akan tampil di sini.');
      prev.disabled = data.page <= 1;
      next.disabled = data.page >= data.pages;
      byId('wm-page').textContent = data.page + ' / ' + data.pages;
      pager.hidden = data.pages <= 1;
    } catch (e) {
      if (sequence!==id) return;
      count.textContent = 'Daftar belum tersedia';
      notice('Penerima belum dapat dimuat',e.message==='limit'?'Tunggu sebentar sebelum mencari lagi.':'Periksa sambungan dan coba lagi.');
      retry.hidden=false;
    } finally {
      clearTimeout(timeout);
      if (sequence===id) list.setAttribute('aria-busy','false');
    }
  }
  function refresh(targetPage, delay=0) {
    if (sending) return;
    page=targetPage;
    const id=++sequence;
    clearTimeout(timer);
    request?.abort();
    choose(null);
    reset.disabled = !(search.value || type.value || status.value);
    count.textContent='Mencari peserta…';
    retry.hidden=pager.hidden=true;
    list.setAttribute('aria-busy','true');
    list.replaceChildren();
    list.scrollTop=0;
    timer=setTimeout(()=>fetchPage(id),delay);
  }
  function initial() {
    if (!panel.hidden && !loaded) {loaded=true;refresh(1);}
  }
  search.addEventListener('input',()=>refresh(1,300));
  search.addEventListener('keydown',e=>{if (e.key==='Enter'){e.preventDefault();refresh(1);}});
  type.addEventListener('change',()=>refresh(1));
  status.addEventListener('change',()=>refresh(1));
  reset.addEventListener('click',()=>{search.value=type.value=status.value='';refresh(1);search.focus();});
  byId('wm-write').addEventListener('click',()=>{
    if (!recipient.value) return;
    message.focus({preventScroll:true});
    byId('wm-recipient').scrollIntoView({block:'start'});
  });
  byId('wm-change').addEventListener('click',()=>{choose(null);search.focus();});
  prev.addEventListener('click',()=>refresh(page-1));
  next.addEventListener('click',()=>refresh(page+1));
  retry.addEventListener('click',()=>refresh(page));
  message.addEventListener('input',()=>{confirm.checked=false;updateSend();});
  confirm.addEventListener('change',updateSend);
  form.addEventListener('submit',e=>{
    if (e.defaultPrevented || sending || !canConfirm() || !confirm.checked) {e.preventDefault();return;}
    sending=true;
    send.disabled=true;
    send.querySelector('span').textContent='Mengirim…';
  });
  window.addEventListener('pageshow',event=>{
    if (!event.persisted) return;
    sending=false;
    send.querySelector('span').textContent='Kirim Pesan';
    loaded=false;
    choose(null);
    initial();
  });
  new MutationObserver(initial).observe(panel,{attributes:true,attributeFilter:['hidden']});
  new MutationObserver(updateSend).observe(expired,{attributes:true,attributeFilter:['hidden']});
  choose(null);
  initial();
})();

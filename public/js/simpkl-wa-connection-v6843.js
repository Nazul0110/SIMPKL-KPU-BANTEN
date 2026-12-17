(() => {
  'use strict';
  const badge=document.getElementById('wa659-connection');
  if(!badge)return;
  const note=document.getElementById('wa659-note'),button=document.getElementById('wa654-open'),profile=document.getElementById('wa655-open'),select=document.getElementById('wa43-number'),expired=document.getElementById('wa6843-expired');
  const labels={DISCONNECTING:['Memutuskan koneksi','Sistem sedang memverifikasi pemutusan nomor.'],PAIRING:['Menghubungkan','Penautan sedang berlangsung.'],WORKING:['Terhubung',''],STARTING:['Menghubungkan','Koneksi sedang disiapkan.'],STOPPED:['Tidak terhubung','Hubungkan nomor jika diperlukan.'],FAILED:['Koneksi terganggu','Sistem akan memeriksa kembali secara otomatis.'],SCAN_QR:['Perlu penautan','Klik Hubungkan Nomor untuk memindai QR.'],SCAN_QR_CODE:['Perlu penautan','Klik Hubungkan Nomor untuk memindai QR.'],OFFLINE:['Layanan tidak tersedia','Pastikan layanan WhatsApp aktif.'],MISMATCH:['Koneksi terganggu','Akun tertaut belum sesuai dengan pengaturan. Putuskan koneksi sebelum menautkan ulang.'],UNVERIFIED:['Perlu verifikasi','Akun aktif, tetapi identitas nomor belum terverifikasi. Jika baru selesai menautkan, tunggu pemeriksaan berikutnya.'],MISSING:['Belum terhubung','Klik Hubungkan Nomor.'],UNCONFIGURED:['Belum terhubung','Hubungkan nomor WhatsApp.'],PASSKEY_REQUIRED:['Perlu verifikasi','Selesaikan verifikasi WhatsApp.'],PASSKEY_CONFIRMATION_REQUIRED:['Perlu verifikasi','Selesaikan verifikasi WhatsApp.']};
  const gateways={READY:'Aktif',UNCONFIGURED:'Belum siap',AUTH_FAILED:'Perlu pemeriksaan',UNAVAILABLE:'Tidak tersedia'};
  const schedulers={ACTIVE:'Berjalan',STALE:'Tidak terpantau',UNKNOWN:'Belum terpantau'};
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
    if(['UNAVAILABLE','CHECKING'].includes(data.gateway)&&!active){badge.dataset.number=saved;if(enabledBox&&!enabledDirty)enabledBox.checked=data.enabled===true;update('enabled',data.enabled===true?'Diaktifkan':'Nonaktif',data.enabled===true);update('scheduler',schedulers[data.scheduler]||'Belum terpantau',data.scheduler==='ACTIVE');uncertain();return;}
    failures=0;checking=data.gateway==='UNAVAILABLE'||data.gateway==='CHECKING';
    const [label,detail]=labels[data.state]||['Belum terpantau','Status koneksi belum tersedia.'];
    badge.textContent=connected?'Terhubung':(data.state==='WORKING'?'Belum terpantau':label);
    badge.classList.remove('wa839-checking');badge.classList.toggle('wa41-online',connected);badge.classList.toggle('wa41-offline',!connected);
    if(note){note.textContent=connected?'':(data.gateway==='AUTH_FAILED'?'Autentikasi layanan gagal. Hubungi pengelola sistem. Tidak perlu scan ulang.':detail||'Status koneksi belum terkonfirmasi.');note.hidden=connected;}
    if(button){button.textContent=connected?'Ganti Nomor':'Hubungkan Nomor';button.disabled=disconnecting||!!pair||data.gateway!=='READY';}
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
    update('enabled',data.enabled===true?'Diaktifkan':'Nonaktif',data.enabled===true);
    update('gateway',gateways[data.gateway]||'Belum terpantau',data.gateway==='READY');
    update('number',connected?'Terhubung':(data.state==='OFFLINE'?'Belum terpantau':label),connected);
    update('scheduler',schedulers[data.scheduler]||'Belum terpantau',data.scheduler==='ACTIVE');
  }
  function clearProfile(){const avatar=document.querySelector('.wa655-avatar');const image=avatar?.querySelector('img'),svg=avatar?.querySelector('svg');if(image){image.onload=null;image.onerror=null;image.hidden=true;image.removeAttribute('src');}if(svg)svg.removeAttribute('hidden');profileNumber='';profileAt=0;}
  function uncertain(){
    failures++;checking=true;
    badge.textContent=failures>=3?'Koneksi belum terpantau':'Memeriksa koneksi...';badge.classList.remove('wa41-online','wa41-offline');badge.classList.add('wa839-checking');
    if(note){note.textContent=failures>=3?'Layanan belum merespons. Pemeriksaan akan dilanjutkan otomatis. Tidak perlu menautkan ulang.':'Memeriksa ulang koneksi. Nomor terakhir tersimpan tetap dipertahankan.';note.hidden=false;}
    if(profile)profile.disabled=true;if(button)button.disabled=true;
    document.getElementById('wa6523-open').disabled=true;
    const n=document.getElementById('wa711-profile-number');if(n)n.textContent=badge.dataset.number?'+'+badge.dataset.number+' — terakhir tersimpan':'Belum terpantau';
    const o=select?.options[0];if(o)o.textContent=badge.dataset.number?'+'+badge.dataset.number+' — terakhir tersimpan':'Belum terpantau';
    for(const key of ['gateway','number'])update(key,'Memeriksa',null);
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
  async function poll(){
    if(ended||busy||profileBusy){schedule();return;}
    if(paused()){schedule();return;}
    busy=true;
    const gen=generation;const controller=new AbortController();request=controller;const timeout=setTimeout(()=>controller.abort(),25000);
    try{
      const response=await fetch(badge.dataset.url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:controller.signal});
      if(paused()||gen!==generation)return;
      if(response.status===401||response.status===419||response.redirected){expire();return;}
      if(response.status===429){uncertain();return;}
      if(!response.ok)throw new Error('Status unavailable');
      const data=await response.json();
      if(!data||typeof data.connected!=='boolean'||typeof data.state!=='string'||typeof data.gateway!=='string'||!Object.hasOwn(data,'saved_number'))throw new Error('Invalid status');
      if(!paused()&&gen===generation){show(data);if(!checking&&data.state==='WORKING'&&data.connected===true&&data.gateway==='READY')loadProfile(data.saved_number);}
    }catch(e){if(!paused()&&gen===generation)uncertain();}
    finally{clearTimeout(timeout);busy=false;request=null;schedule();}
  }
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
      update('number','Terhubung',true);update('gateway','Aktif',true);if(note){note.hidden=true;note.textContent='';}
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

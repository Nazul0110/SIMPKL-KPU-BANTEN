(() => {
  'use strict';
  const dialog=document.getElementById('wa654-pair');if(!dialog)return;
  const get=id=>document.getElementById(id);
  const number=get('wa654-number'),field=get('wa838-number-field'),start=get('wa654-start'),status=get('wa654-status'),qr=get('wa654-qr'),wrap=get('wa654-qrwrap'),codeWrap=get('wa6845-codewrap'),code=get('wa6845-code'),requestCode=get('wa6845-request'),halt=get('wa6845-switch');
  const methods=[...dialog.querySelectorAll('input[name="wa6845-method"]')];
  const csrf=document.querySelector('#wa43-settings input[name="_token"]')?.value;
  let controller=null,timer=null,attempt='',pairToken='',deadline=0,busy=false,cancelling=false,active=false,adopt='',readyAt=0,codeUntil=0,failures=0;
  const method=()=>methods.find(x=>x.checked)?.value||'qr';
  const newId=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
  function say(message,error=false){status.textContent=message;status.hidden=false;status.dataset.error=error?'1':'0';}
  function syncMethod(){field.hidden=method()!=='code';number.required=method()==='code';}
  function clearVisual(){wrap.hidden=true;qr.removeAttribute('src');codeWrap.hidden=true;code.textContent='';code.hidden=true;requestCode.disabled=true;readyAt=0;codeUntil=0;}
  function lock(value){active=value;start.disabled=value;methods.forEach(m=>m.disabled=value);number.disabled=value;halt.hidden=!value;get('wa654-cancel').textContent=value?'Batalkan':'Tutup';}
  function reset(){clearTimeout(timer);timer=null;attempt='';pairToken='';deadline=0;adopt='';failures=0;clearVisual();lock(false);start.textContent='Hubungkan WhatsApp';}
  async function post(url,data){
    busy=true;requestCode.disabled=true;const ctl=new AbortController();controller=ctl;const timeout=setTimeout(()=>ctl.abort(),data.cancel?10000:45000);
    try{const response=await fetch(url,{method:'POST',signal:ctl.signal,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});const result=await response.json();if(!response.ok){const err=new Error(response.status===429?'Terlalu banyak percobaan. Coba lagi nanti.':response.status===419||response.status===401?'Sesi admin berakhir. Silakan masuk kembali.':result.errors?'Periksa nomor WhatsApp.':result.message||'Layanan belum merespons.');err.httpStatus=response.status;throw err;}const p=response.headers.get('X-SIMPKL-Pair-Token');if(p)result.pairToken=p;return result;}finally{clearTimeout(timeout);busy=false;controller=null;}
  }
  async function cancel(close=false,message='Percobaan penautan dihentikan.'){
    if(cancelling)return;cancelling=true;clearTimeout(timer);const id=attempt;
    say('Menghentikan penautan...');
    try{
      if(busy){controller?.abort();for(let i=0;i<20&&busy;i++)await new Promise(r=>setTimeout(r,50));}
      if(id){let ok=false;for(let i=0;i<2&&!ok;i++){try{const result=await post(dialog.dataset.status,{attempt_id:id,cancel:true});ok=true;if(result.state==='connected'){close=true;message=result.message;document.dispatchEvent(new CustomEvent('simpkl-wa-pair-connected',{detail:result}));}}catch(e){if(i<1)await new Promise(r=>setTimeout(r,1500));}}
      if(!ok){message='Percobaan dihentikan di halaman ini. Jika layanan belum merespons, sesi akan berakhir otomatis dalam batas waktunya.';}}
    }finally{reset();cancelling=false;if(close){dialog.close();}else{say(message,true);start.textContent='Coba Lagi';}document.dispatchEvent(new Event('simpkl-wa-pair-closed'));}
  }
  function finish(result){reset();dialog.close();document.dispatchEvent(new CustomEvent('simpkl-wa-pair-connected',{detail:result}));}
  function render(result){
    if(result.pairToken)pairToken=result.pairToken;
    if(result.state==='connected'){finish(result);return false;}
    if(result.state==='failed'||result.state==='cancelled'){reset();say(result.message,true);start.textContent='Coba Lagi';document.dispatchEvent(new Event('simpkl-wa-pair-closed'));return false;}
    if(result.state==='existing'){reset();adopt=result.number;say(result.message+' +'+result.number);start.textContent='Gunakan +'+result.number;return false;}
    say(result.message||'Memeriksa koneksi WhatsApp.');
    if(result.state==='qr'){if(typeof result.qr==='string'&&result.qr.startsWith('data:image/png;base64,')){if(qr.getAttribute('src')!==result.qr)qr.src=result.qr;wrap.hidden=false;}else{wrap.hidden=true;qr.removeAttribute('src');}}else{wrap.hidden=true;qr.removeAttribute('src');}
    if(['code','code_ready'].includes(result.state)){
      codeWrap.hidden=false;
      if(result.state==='code'&&/^[A-Z0-9]{4}-[A-Z0-9]{4}$/.test(result.code||'')){code.textContent=result.code;code.hidden=false;codeUntil=Date.now()+120000;}
      if(codeUntil&&Date.now()>=codeUntil){code.hidden=true;code.textContent='';codeUntil=0;}
      readyAt=Date.now()+Math.max(0,Number(result.retry_after)||0)*1000;
      requestCode.disabled=Date.now()<readyAt;requestCode.textContent=requestCode.disabled?'Tunggu sebelum meminta ulang':'Minta Kode Baru';
    }else{codeWrap.hidden=true;code.hidden=true;code.textContent='';codeUntil=0;}
    return true;
  }
  function schedule(){clearTimeout(timer);if(active&&!cancelling)timer=setTimeout(()=>poll(),4000);}
  async function poll(wantsCode=false){
    if(!active||cancelling||busy||!dialog.open)return;
    if(Date.now()>=deadline){await cancel(false,'Waktu penautan habis. Jika WhatsApp menolak, coba lagi nanti.');return;}
    try{const result=await post(dialog.dataset.status,{attempt_id:attempt,pair_token:pairToken||null,request_code:wantsCode});if(cancelling||!dialog.open)return;failures=0;if(render(result))schedule();}
    catch(e){if(cancelling||!dialog.open)return;if(++failures<=2&&![401,419,429,422].includes(e.httpStatus)){say('Memeriksa kembali koneksi...');schedule();}else await cancel(false,e.message||'Penautan gagal. Coba lagi nanti.');}
  }
  async function begin(){
    if(busy||active||cancelling)return;
    if(method()==='code'&&!number.value.trim()){say('Masukkan nomor WhatsApp.',true);number.focus();return;}
    const approved=adopt;reset();attempt=newId();deadline=Date.now()+180000;lock(true);say('Menyiapkan koneksi WhatsApp...');
    try{const result=await post(dialog.dataset.start,{number:method()==='code'?number.value.trim():null,method:method(),attempt_id:attempt,adopt_number:approved||null});if(cancelling||!dialog.open)return;if(render(result))schedule();}
    catch(e){if(!cancelling)await cancel(false,e.message||'Penautan gagal. Coba lagi nanti.');}
  }
  get('wa654-open')?.addEventListener('click',()=>{
    if(get('wa659-connection')?.classList.contains('wa41-online')){get('wa6523-open')?.click();return;}
    reset();status.hidden=true;number.value=dialog.dataset.current||'';methods.forEach(x=>x.checked=x.value==='qr');syncMethod();dialog.showModal();document.dispatchEvent(new Event('simpkl-wa-pair-open'));
  });
  methods.forEach(x=>x.addEventListener('change',()=>{adopt='';start.textContent='Hubungkan WhatsApp';syncMethod();}));
  number.addEventListener('input',()=>{adopt='';start.textContent='Hubungkan WhatsApp';});
  start.addEventListener('click',begin);halt.addEventListener('click',()=>cancel(false));
  requestCode.addEventListener('click',()=>{if(!busy&&!requestCode.disabled&&Date.now()>=readyAt){clearTimeout(timer);poll(true);}});
  const close=()=>{if(active||busy)cancel(true);else{reset();dialog.close();}};
  get('wa654-close').addEventListener('click',close);get('wa654-cancel').addEventListener('click',close);
  dialog.addEventListener('cancel',e=>{e.preventDefault();close();});
  dialog.addEventListener('close',()=>document.dispatchEvent(new Event('simpkl-wa-pair-closed')));
})();

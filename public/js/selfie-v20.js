(function () {
  'use strict';
  const byId = id => document.getElementById(id);
  const dialog = byId('simpkl-selfie-dialog');
  if (!dialog) return;
  const forms = {masuk:byId('simpkl-selfie-form'), pulang:byId('simpkl-pulang-form')};
  const fields = {masuk:byId('simpkl-foto-masuk'), pulang:byId('simpkl-foto-pulang')};
  const source = byId('fc86-detector');
  const video = byId('simpkl-selfie-video'), preview = byId('simpkl-selfie-pratinjau');
  const frame = video.closest('.simpkl-selfie-frame'), guide = byId('fc86-guide');
  const shutter = byId('simpkl-selfie-ambil'), send = byId('simpkl-selfie-kirim');
  const again = byId('simpkl-selfie-ulang'), close = byId('simpkl-selfie-tutup');
  const error = byId('simpkl-selfie-error'), retry = byId('fc86-retry');
  const small = document.createElement('canvas');
  const ctx = small.getContext('2d', {willReadFrequently:true});
  let active = null, kind = '', saved = null, previewUrl = null, submitting = false;
  let weights = null, fallback = null;
  const messages = {
    start:['Menyiapkan kamera','Pastikan hanya wajah Anda yang terlihat.'],
    loading:['Menyiapkan deteksi wajah','Posisikan wajah di dalam bingkai.'],
    none:['Wajah belum terdeteksi','Hadapkan wajah ke kamera. Bersihkan lensa bila perlu.'],
    dark:['Wajah belum terlihat','Coba hadap ke arah cahaya atau bersihkan lensa.'],
    multiple:['Lebih dari satu wajah','Pastikan hanya Anda yang terlihat di kamera.'],
    center:['Geser ke tengah','Posisikan wajah di tengah bingkai.'],
    small:['Wajah terlalu jauh','Dekatkan wajah ke kamera sedikit lagi.'],
    wait:['Pertahankan posisi','Tunggu sebentar sampai bingkai berwarna hijau.'],
    ready:['Wajah terdeteksi','Tekan Ambil Foto saat Anda siap.'],
    dim:['Wajah terdeteksi','Cahaya redup. Anda tetap bisa mengambil foto.'],
    check:['Memeriksa foto','Sebentar, foto Anda sedang diperiksa.'],
    preview:['Periksa foto Anda','Pastikan wajah terlihat jelas sebelum mengirim.'],
    retry:['Kamera perlu disiapkan ulang','Periksa petunjuk di bawah, lalu coba lagi.']
  };
  function hint(state) {
    if (dialog.dataset.face === state) return;
    dialog.dataset.face = state;
    const [label, detail] = messages[state];
    byId('fc86-title').textContent = label;
    byId('fc86-detail').textContent = detail;
  }
  function warn(text) {
    error.hidden = !text;
    error.textContent = text;
  }
  function fit(w,h) {
    if (!w || !h) return;
    frame.style.setProperty('--simpkl-camera-ratio', String(w/h));
    frame.style.setProperty('--fc86-w', Math.min(76, 60*h/w) + '%');
    frame.style.setProperty('--fc86-h', Math.min(81, 96*w/h) + '%');
  }
  const valid = job => job === active && dialog.open;
  function stop() {
    const job = active;
    active = null;
    if (!job) return;
    clearTimeout(job.timer);
    clearTimeout(job.stale);
    clearTimeout(job.startTimeout);
    job.abort.abort();
    if (job.stream) job.stream.getTracks().forEach(track => track.stop());
    if (job.engine) job.engine.close();
    video.srcObject = null;
    shutter.disabled = true;
  }
  function discard() {
    stop();
    saved = null;
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    Object.values(fields).forEach(input => {input.value = '';});
    preview.removeAttribute('src');
    video.hidden = false;
    guide.hidden = false;
    preview.hidden = true;
    again.hidden = send.hidden = retry.hidden = true;
    again.disabled = close.disabled = false;
    send.disabled = shutter.disabled = true;
    shutter.hidden = false;
    frame.style.removeProperty('--simpkl-camera-ratio');
    warn('');
  }
  function fail(job, text) {
    if (!valid(job)) return;
    stop();
    hint('retry');
    warn(text);
    retry.hidden = false;
    guide.hidden = shutter.hidden = true;
  }
  function reset(job) {
    job.first = job.last = job.count = 0;
    shutter.disabled = true;
    clearTimeout(job.stale);
  }
  async function prepare(job) {
    if (!source || !ctx) throw new Error('detector');
    if (!weights) {
      const timeout = setTimeout(() => job.abort.abort(), 16000);
      try {
        const response = await fetch(source.dataset.model, {
          mode:'same-origin', credentials:'same-origin', cache:'force-cache', signal:job.abort.signal
        });
        if (!response.ok || response.redirected) throw new Error('model');
        const data = await response.arrayBuffer();
        if (data.byteLength !== 209688) throw new Error('model');
        if (window.crypto && window.crypto.subtle) {
          const hash = new Uint8Array(await window.crypto.subtle.digest('SHA-256', data));
          const actual = Array.from(hash, b => b.toString(16).padStart(2,'0')).join('');
          if (actual !== '280b47a50201ab7c62d7efd4203d69d36e4a62c108bf8b702b11a7e8e2f2fae1') throw new Error('model');
        }
        weights = data;
      } finally {
        clearTimeout(timeout);
      }
    }
    if (!valid(job)) return;
    let worker, rejectCurrent = null;
    function closeWorker() {
      if (worker) worker.terminate();
      worker = null;
      if (rejectCurrent) rejectCurrent();
    }
    function ask(data) {
      return new Promise((resolve, reject) => {
        let ended = false;
        const end = result => {
          if (ended) return;
          ended = true;
          clearTimeout(timer);
          rejectCurrent = null;
          if (result) resolve(result);
          else reject(new Error('worker'));
        };
        const timer = setTimeout(() => end(null), 3500);
        rejectCurrent = () => end(null);
        worker.onmessage = e => end(e.data);
        worker.onerror = e => {e.preventDefault();end(null);};
        worker.onmessageerror = () => end(null);
        try {worker.postMessage(data);} catch (_) {end(null);}
      });
    }
    job.engine = {
      close:closeWorker,
      async scan(data) {
        if (worker) {
          try { return await ask(data); } catch (_) {closeWorker();}
        }
        if (!valid(job)) throw new Error('cancel');
        if (!fallback) fallback = window.SimpklFace860(weights);
        return fallback(data.gray, data.width, data.height);
      }
    };
    if (window.Worker) {
      try {
        worker = new Worker(source.src);
        const ready = await ask({model:weights});
        if (!ready.ready) closeWorker();
      } catch (_) {closeWorker();}
    }
    if (!worker && !window.SimpklFace860) throw new Error('detector');
  }

  function thumbnail(image, w, h, mirror) {
    const scale = Math.min(1, 240/Math.max(w,h));
    const width = Math.round(w*scale), height = Math.round(h*scale);
    if (small.width !== width || small.height !== height) {
      small.width = width;
      small.height = height;
    }
    ctx.setTransform(mirror ? -1 : 1,0,0,1,mirror ? width : 0,0);
    ctx.drawImage(image,0,0,width,height);
    const pixels = ctx.getImageData(0,0,width,height).data;
    const gray = new Uint8Array(width * height);
    let light = 0, min = 255, max = 0;
    for (let i=0,p=0;i<gray.length;i++,p+=4) {
      const y = (77*pixels[p] + 150*pixels[p+1] + 29*pixels[p+2] + 128) >> 8;
      light += y;
      if (y < min) min = y;
      if (y > max) max = y;
      gray[i] = y;
    }
    if (max-min >= 14 && max-min < 155) {
      const gain = Math.min(2.5, 176/(max-min));
      for (let i=0;i<gray.length;i++) gray[i] = Math.round((gray[i]-min)*gain);
    }
    return {gray,width,height,dim:light/gray.length < 58};
  }

  function live(job) {
    return valid(job) && job.stream && job.stream.active && video.readyState >= 2 &&
      job.stream.getVideoTracks().some(track=>track.readyState==='live' && !track.muted && track.enabled) &&
      !video.paused && !!video.videoWidth && !!video.videoHeight && !document.hidden;
  }
  async function observe(job) {
    if (!valid(job) || job.capturing) return;
    if (!live(job)) {
      reset(job);
      hint('loading');
      if (performance.now() - job.lastFrame > 8500) {
        fail(job,'Gambar kamera terhenti. Tutup aplikasi lain yang memakai kamera lalu coba lagi.');
        return;
      }
      job.timer = setTimeout(() => observe(job), 240);
      return;
    }
    job.lastFrame = performance.now();
    const start = job.lastFrame;
    const width = video.videoWidth, height = video.videoHeight;
    try {
      const pixels = thumbnail(video,width,height,true);
      job.pending = job.engine.scan(pixels);
      const result = await job.pending;
      job.pending = null;
      if (!valid(job) || job.capturing) return;
      const now = performance.now();
      if (!live(job) || width !== video.videoWidth || height !== video.videoHeight) {
        reset(job);
        hint('loading');
      } else if (result.state !== 'ok') {
        reset(job);
        hint(result.state === 'none' && pixels.dim ? 'dark' : result.state);
      } else {
        if (!job.first || now-job.last > 1400) {job.first=now;job.count=0;}
        job.count++;
        job.last = now;
        const ready = now-job.first >= 1000 && job.count >= 3;
        hint(ready ? (pixels.dim ? 'dim' : 'ready') : 'wait');
        shutter.disabled = !ready;
        if (ready && !error.hidden) warn('');
        clearTimeout(job.stale);
        job.stale = setTimeout(() => {
          if (valid(job) && !job.capturing) {reset(job);hint('loading');}
        },1400);
      }
      job.timer = setTimeout(() => observe(job), Math.max(135, 220-(now-start)));
    } catch (_) {
      fail(job,'Pemeriksaan wajah terhenti. Coba lagi atau muat ulang halaman.');
    }
  }

  async function startCamera() {
    discard();
    hint('start');
    const job = {abort:new AbortController(), stream:null, capturing:false};
    active = job;
    reset(job);
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      fail(job,'Gunakan browser yang mendukung kamera melalui HTTPS atau localhost.');
      return;
    }
    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        audio:false, video:{facingMode:{ideal:'user'},width:{ideal:960},height:{ideal:720}}
      });
      if (!valid(job)) {stream.getTracks().forEach(t=>t.stop());return;}
      job.stream = stream;
      stream.getVideoTracks().forEach(track => {
        track.addEventListener('ended',()=>fail(job,'Kamera terputus. Periksa izin kamera lalu coba lagi.'));
        track.addEventListener('mute',()=>{if(valid(job) && !job.capturing){reset(job);hint('loading');}});
      });
      video.srcObject = stream;
      job.startTimeout = setTimeout(()=>fail(job,'Kamera belum menampilkan gambar. Tutup aplikasi kamera lain lalu coba lagi.'),12000);
      await video.play();
      clearTimeout(job.startTimeout);
      if (!valid(job)) return;
      fit(video.videoWidth,video.videoHeight);
    } catch (e) {
      fail(job, e.name==='NotAllowedError' ? 'Izinkan akses kamera di pengaturan browser, lalu coba lagi.' : 'Kamera tidak dapat dibuka. Periksa izin atau tutup aplikasi lain yang memakai kamera.');
      return;
    }
    hint('loading');
    try {
      await prepare(job);
      if (!valid(job)) return;
      job.lastFrame = performance.now();
      observe(job);
    } catch (_) {
      fail(job,'Deteksi wajah belum dapat dimuat. Periksa koneksi dan coba lagi. Jika berulang, hubungi admin.');
    }
  }

  function open(kindName, button) {
    if (submitting || dialog.open || button.disabled) return;
    kind = kindName;
    const label = kind === 'masuk' ? 'Masuk' : 'Pulang';
    byId('simpkl-selfie-title').textContent = 'Foto Absen ' + label;
    send.textContent = 'Kirim Absen ' + label;
    dialog.showModal();
    startCamera();
  }
  [[byId('simpkl-buka-kamera'),'masuk'],[byId('simpkl-btn-pulang'),'pulang']].forEach(([button,name])=>{
    if (button) button.addEventListener('click',()=>open(name,button));
  });
  video.addEventListener('resize', () => {
    if (active && !active.capturing && active.stream) {
      reset(active);
      fit(video.videoWidth,video.videoHeight);
    }
  });

  async function capture() {
    const job = active;
    if (!job || job.capturing || submitting || shutter.disabled || !live(job) || performance.now()-job.last > 1400) return;
    job.capturing = true;
    clearTimeout(job.timer);
    reset(job);
    warn('');
    hint('check');
    let uri = null;
    try {
      const w=video.videoWidth, h=video.videoHeight;
      const scale=Math.min(1,1024/Math.max(w,h));
      const canvas=document.createElement('canvas');
      canvas.width=Math.round(w*scale);
      canvas.height=Math.round(h*scale);
      if (Math.min(canvas.width,canvas.height)<120) {
        fail(job,'Ukuran gambar kamera terlalu kecil. Periksa pengaturan kamera atau hubungi admin.');
        return;
      }
      const drawing=canvas.getContext('2d');
      drawing.setTransform(-1,0,0,1,canvas.width,0);
      drawing.drawImage(video,0,0,canvas.width,canvas.height);
      const blob = await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',0.82));
      if (!valid(job)) return;
      if (!blob || blob.type!=='image/jpeg' || blob.size>2097152) throw new Error('format');
      const photo = new Image();
      uri=URL.createObjectURL(blob);
      await new Promise((resolve,reject)=>{photo.onload=resolve;photo.onerror=reject;photo.src=uri;});
      if (job.pending) await job.pending;
      if (!valid(job)) return;
      const pixels = thumbnail(photo,canvas.width,canvas.height,false);
      const result = await job.engine.scan(pixels);
      if (!valid(job)) return;
      if (result.state!=='ok') {
        hint(result.state === 'none' && pixels.dim ? 'dark' : result.state);
        warn('Foto belum sesuai. Posisikan wajah dan ambil ulang.');
        job.capturing=false;
        job.timer=setTimeout(()=>observe(job),450);
        return;
      }
      saved=blob;
      previewUrl=uri;
      uri=null;
      preview.src=previewUrl;
      fit(canvas.width,canvas.height);
      preview.hidden=again.hidden=send.hidden=false;
      guide.hidden=video.hidden=shutter.hidden=true;
      send.disabled=false;
      hint('preview');
      stop();
    } catch (_) {
      fail(job,'Gambar tidak dapat diproses. Coba ambil foto kembali.');
    } finally {
      if (uri) URL.revokeObjectURL(uri);
    }
  }
  shutter.addEventListener('click',capture);
  again.addEventListener('click',()=>{if (!submitting) startCamera();});
  retry.addEventListener('click',()=>{if (!submitting) startCamera();});
  function unlock() {
    submitting=false;
    send.disabled = !saved;
    again.disabled = close.disabled = false;
    send.textContent = 'Kirim Absen ' + (kind==='masuk' ? 'Masuk' : 'Pulang');
  }
  for (const [name,form] of Object.entries(forms)) {
    form.addEventListener('formdata', e=>{
      if (name===kind && saved && submitting) e.formData.set(fields[name].name,saved,'selfie-'+name+'.jpg');
    });
    form.addEventListener('simpkl-geo-failed',()=>{if(name===kind) unlock();});
  }
  send.addEventListener('click',()=>{
    if (submitting || !saved || preview.hidden || !dialog.open) return;
    warn('');
    try {
      const dt=new DataTransfer();
      dt.items.add(new File([saved],'selfie-'+kind+'.jpg',{type:'image/jpeg'}));
      fields[kind].files=dt.files;
    } catch (_) {
      if (!('FormDataEvent' in window)) {
        warn('Browser tidak mendukung pengiriman foto. Gunakan browser lain atau perbarui browser Anda.');
        return;
      }
    }
    submitting = true;
    send.disabled = again.disabled = close.disabled = true;
    send.textContent='Memeriksa lokasi…';
    try {forms[kind].requestSubmit();}
    catch (_) {unlock();warn('Pengiriman belum didukung. Perbarui browser lalu coba lagi.');}
  });
  close.addEventListener('click',()=>{if(!submitting)dialog.close();});
  dialog.addEventListener('cancel',e=>{if(submitting)e.preventDefault();else stop();});
  dialog.addEventListener('close',()=>{if(!dialog.open){discard();submitting=false;}});
  document.addEventListener('visibilitychange',()=>{
    if (document.hidden && active && active.stream && !active.capturing) {
      fail(active,'Kamera dijeda saat halaman ditinggalkan. Buka kembali kamera untuk melanjutkan.');
    }
  });
  window.addEventListener('pagehide',()=>{stop();if(dialog.open)dialog.close();discard();submitting=false;});
})();

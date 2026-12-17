(() => {
  'use strict';
  const form = document.querySelector('[data-profile-crop]');
  const dialog = document.getElementById('pc6903-dialog');
  if (!form || !dialog || typeof dialog.showModal !== 'function' || typeof DataTransfer !== 'function' || typeof File !== 'function' || !HTMLCanvasElement.prototype.toBlob) return;
  const input = form.querySelector('#photo');
  const submit = form.querySelector('button[type="submit"]');
  const status = form.querySelector('#pc6903-status');
  const portrait = document.querySelector('.profile-v43-portrait img');
  const original = portrait.getAttribute('src');
  const canvas = dialog.querySelector('canvas');
  const ctx = canvas.getContext('2d', {alpha:false});
  if (!ctx) return;
  const zoom = dialog.querySelector('#pc6903-zoom');
  const horizontal = dialog.querySelector('#pc6903-x');
  const vertical = dialog.querySelector('#pc6903-y');
  const apply = dialog.querySelector('[data-pc-apply]');
  const error = dialog.querySelector('#pc6903-error');
  const reset = dialog.querySelector('[data-pc-reset]');
  let source = null, sourceUrl = null, previewUrl = null, pending = false, sequence = 0, drag = null, busy = false;
  let approvedFile = null;
  submit.disabled = true;
  function releaseSource() {
    if (sourceUrl) URL.revokeObjectURL(sourceUrl);
    sourceUrl = null; source = null; drag = null;
  }
  function restore() {
    sequence++; releaseSource();
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null; approvedFile = null;
    portrait.setAttribute('src', original);
    input.value = ''; submit.disabled = true; pending = false; busy = false; apply.disabled = false;
    status.textContent = '';
  }
  function geometry() {
    const size = Math.min(source.naturalWidth, source.naturalHeight) / Number(zoom.value);
    const spanX = source.naturalWidth - size, spanY = source.naturalHeight - size;
    return {size, spanX, spanY, x:spanX * Number(horizontal.value)/100, y:spanY * Number(vertical.value)/100};
  }
  function paint() {
    if (!source) return;
    const g = geometry();
    ctx.fillStyle = '#fff'; ctx.fillRect(0,0,canvas.width,canvas.height);
    ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(source,g.x,g.y,g.size,g.size,0,0,canvas.width,canvas.height);
    horizontal.disabled = g.spanX < 0.01; vertical.disabled = g.spanY < 0.01;
  }
  function defaults() { zoom.value = '1'; horizontal.value = '50'; vertical.value = '50'; paint(); }
  function cancel() { restore(); if (dialog.open) dialog.close(); }
  function fail(message) { restore(); status.textContent = message; status.dataset.tone = 'error'; }
  input.addEventListener('change', () => {
    const file = input.files[0];
    restore(); status.dataset.tone = '';
    if (!file) return;
    if (!['image/jpeg','image/png','image/webp'].includes(file.type)) { fail('Gunakan foto JPG, PNG, atau WebP.'); return; }
    if (file.size > 2*1024*1024) { fail('Ukuran foto maksimal 2 MB.'); return; }
    const token = sequence;
    status.textContent = 'Menyiapkan foto…';
    const img = new Image(); sourceUrl = URL.createObjectURL(file);
    img.onload = () => {
      if (token !== sequence) return;
      if (Math.min(img.naturalWidth,img.naturalHeight)<80 || Math.max(img.naturalWidth,img.naturalHeight)>4096) { fail('Dimensi foto harus antara 80 dan 4096 piksel.'); return; }
      source = img; defaults(); pending = true; error.textContent = ''; status.textContent = '';
      try { dialog.showModal(); zoom.focus(); } catch (_) { fail('Pratinjau tidak dapat dibuka. Pilih foto kembali.'); }
    };
    img.onerror = () => { if (token === sequence) fail('Foto tidak dapat dibaca. Pilih berkas lain.'); };
    img.src = sourceUrl;
  });
  [zoom,horizontal,vertical].forEach(el => el.addEventListener('input',paint));
  reset.addEventListener('click',defaults);
  canvas.addEventListener('pointerdown', e => {
    if (!source || busy || !e.isPrimary || e.button !== 0) return;
    drag = {id:e.pointerId,x:e.clientX,y:e.clientY,h:Number(horizontal.value),v:Number(vertical.value),g:geometry()};
    canvas.setPointerCapture(e.pointerId);
  });
  canvas.addEventListener('pointermove', e => {
    if (!drag || drag.id !== e.pointerId || !source) return;
    const rect = canvas.getBoundingClientRect(), g = drag.g;
    const clamp = n => Math.min(100,Math.max(0,n));
    if (g.spanX > 0.01) horizontal.value = String(clamp(drag.h-(e.clientX-drag.x)*g.size/rect.width/g.spanX*100));
    if (g.spanY > 0.01) vertical.value = String(clamp(drag.v-(e.clientY-drag.y)*g.size/rect.height/g.spanY*100));
    paint();
  });
  ['pointerup','pointercancel','lostpointercapture'].forEach(name => canvas.addEventListener(name, () => { drag = null; }));
  dialog.querySelectorAll('[data-pc-cancel]').forEach(el => el.addEventListener('click',cancel));
  dialog.addEventListener('cancel',e => { e.preventDefault(); cancel(); });
  dialog.addEventListener('close', () => { if (!dialog.open && pending) restore(); });
  apply.addEventListener('click', () => {
    if (!source || busy) return;
    busy = true; apply.disabled = true; error.textContent = '';
    const token = sequence;
    try {
      canvas.toBlob(blob => {
        if (sequence !== token || !pending || !dialog.open) return;
        busy = false; apply.disabled = false;
        if (!blob || blob.size > 2*1024*1024 || blob.type !== 'image/jpeg') { error.textContent = 'Foto belum dapat disiapkan. Silakan coba kembali.'; return; }
        try {
          const file = new File([blob],'foto-profil.jpg',{type:'image/jpeg'});
          const transfer = new DataTransfer(); transfer.items.add(file); input.files = transfer.files;
          if (input.files.length !== 1 || input.files[0].size !== file.size) throw new Error('file');
          approvedFile = input.files[0];
          previewUrl = URL.createObjectURL(blob); portrait.src = previewUrl;
          pending = false; releaseSource(); submit.disabled = false;
          status.dataset.tone = ''; status.textContent = 'Pratinjau siap. Klik Simpan Foto untuk memperbarui profil.';
          dialog.close(); submit.focus();
        } catch (_) { error.textContent = 'Foto tidak dapat disiapkan oleh browser. Coba pilih ulang.'; }
      },'image/jpeg',0.92);
    } catch (_) { busy = false; apply.disabled = false; error.textContent = 'Foto gagal diproses. Silakan coba kembali.'; }
  });
  form.addEventListener('submit',e => {
    if (pending || !approvedFile || !input.files.length || input.files[0] !== approvedFile) { e.preventDefault(); status.textContent = 'Pilih dan sesuaikan foto terlebih dahulu.'; return; }
    submit.disabled = true;
  });
  window.addEventListener('pageshow', e => { if (e.persisted) restore(); });
})();

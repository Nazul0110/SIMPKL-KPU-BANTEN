                                                        
(function () {
  'use strict';
  const openButton = document.getElementById('simpkl-buka-kamera');
  const dialog = document.getElementById('simpkl-selfie-dialog');
  const checkout = document.getElementById('simpkl-btn-pulang');
  const forms = { masuk: document.getElementById('simpkl-selfie-form'), pulang: document.getElementById('simpkl-pulang-form') };
  const inputs = { masuk: document.getElementById('simpkl-foto-masuk'), pulang: document.getElementById('simpkl-foto-pulang') };
  if (!dialog || !forms.masuk || !forms.pulang || !inputs.masuk || !inputs.pulang) return;
  const title = document.getElementById('simpkl-selfie-title');
  let mode = 'masuk';
  let form = forms.masuk;
  let input = inputs.masuk;

  const video = document.getElementById('simpkl-selfie-video');
  const preview = document.getElementById('simpkl-selfie-pratinjau');
  const takeButton = document.getElementById('simpkl-selfie-ambil');
  const retakeButton = document.getElementById('simpkl-selfie-ulang');
  const submitButton = document.getElementById('simpkl-selfie-kirim');
  const closeButton = document.getElementById('simpkl-selfie-tutup');
  const errorBox = document.getElementById('simpkl-selfie-error');
  const frame = video.closest('.simpkl-selfie-frame');
  let stream = null;
  let capturing = false;
  let photo = null;
  let objectUrl = null;
  let busy = false;
  let cameraSession = 0;

  function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = !message;
  }
  function syncFrame(width, height) {
    if (frame && width > 0 && height > 0) frame.style.setProperty('--simpkl-camera-ratio', String(width / height));
  }
  video.addEventListener('loadedmetadata', () => syncFrame(video.videoWidth, video.videoHeight));
  video.addEventListener('resize', () => { if (!video.hidden && stream) syncFrame(video.videoWidth, video.videoHeight); });
  function stopCamera() {
    cameraSession++;
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
    video.srcObject = null;
  }
  function clearPhoto() {
    photo = null;
    capturing = false;
    if (frame) frame.style.removeProperty('--simpkl-camera-ratio');
    Object.values(inputs).forEach(field => { field.value = ''; });
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = null;
    preview.removeAttribute('src');
    preview.hidden = true;
    video.hidden = false;
    retakeButton.hidden = true;
    submitButton.hidden = true;
    submitButton.disabled = false;
    takeButton.hidden = false;
    takeButton.disabled = true;
  }
  async function startCamera() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      showError('Kamera hanya tersedia di localhost atau website HTTPS.');
      return;
    }
    const session = ++cameraSession;
    try {
      const acquired = await navigator.mediaDevices.getUserMedia({
        audio: false,
        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }
      });
      // Pengguna mungkin sudah menutup dialog saat izin kamera muncul.
      if (session !== cameraSession || !dialog.open) {
        acquired.getTracks().forEach(track => track.stop());
        return;
      }
      stream = acquired;
      video.srcObject = stream;
      await video.play();
      if (session !== cameraSession || !dialog.open) return;
      syncFrame(video.videoWidth, video.videoHeight);
      takeButton.disabled = false;
    } catch (error) {
      if (session !== cameraSession) return;
      stopCamera();
      if (dialog.open) showError('Kamera tidak dapat dibuka. Periksa izin kamera di browser.');
    }
  }
  async function openCamera(kind, button) {
    if (!button || button.disabled || busy || dialog.open) return;
    mode = kind;
    form = forms[kind];
    input = inputs[kind];
    clearPhoto();
    const label = kind === 'pulang' ? 'Pulang' : 'Masuk';
    title.textContent = 'Foto Absen ' + label;
    submitButton.textContent = 'Kirim Absen ' + label;
    showError('');
    dialog.showModal();
    await startCamera();
  }
  openButton?.addEventListener('click', () => openCamera('masuk', openButton));
  checkout?.addEventListener('click', () => openCamera('pulang', checkout));
  takeButton.addEventListener('click', function () {
    if (!stream || !video.videoWidth || !video.videoHeight || busy || capturing) return;
    const session = cameraSession;
    const maxSide = 1024;
    const ratio = Math.min(1, maxSide / Math.max(video.videoWidth, video.videoHeight));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(video.videoWidth * ratio);
    canvas.height = Math.round(video.videoHeight * ratio);
    const ctx = canvas.getContext('2d');
    if (!ctx) { showError('Gagal mengambil foto.'); return; }
    // Selfie sesuai pratinjau kamera dan metadata EXIF tidak ikut tersimpan.
    ctx.translate(canvas.width, 0);
    ctx.scale(-1, 1);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    capturing = true;
    takeButton.disabled = true;
    canvas.toBlob(function (blob) {
      if (session !== cameraSession || !dialog.open) return;
      capturing = false;
      if (!blob || blob.size > 2 * 1024 * 1024) {
        takeButton.disabled = false;
        showError('Foto terlalu besar. Silakan ambil ulang.');
        return;
      }
      syncFrame(canvas.width, canvas.height);
      photo = blob;
      objectUrl = URL.createObjectURL(blob);
      preview.src = objectUrl;
      preview.hidden = false;
      video.hidden = true;
      takeButton.hidden = true;
      retakeButton.hidden = false;
      submitButton.hidden = false;
      stopCamera();
      showError('');
    }, 'image/jpeg', 0.78);
  });
  retakeButton.addEventListener('click', async function () {
    clearPhoto();
    showError('');
    await startCamera();
  });
  submitButton.addEventListener('click', function () {
    if (busy || !photo) return;
    try {
      const dt = new DataTransfer();
      dt.items.add(new File([photo], 'selfie-' + mode + '.jpg', { type: 'image/jpeg' }));
      input.files = dt.files;
    } catch (e) {
      showError('Browser belum mendukung kamera absensi. Gunakan Chrome atau Safari terbaru.');
      return;
    }
    busy = true;
    submitButton.disabled = true;
    retakeButton.disabled = true;
    closeButton.disabled = true;
    submitButton.textContent = 'Mengirim...';
    form.requestSubmit();
  });
  Object.values(forms).forEach(f => f.addEventListener('simpkl-geo-failed', function () {
    if (f !== form) return;
    busy = false;
    submitButton.disabled = false;
    retakeButton.disabled = false;
    closeButton.disabled = false;
    submitButton.textContent = 'Kirim Absen ' + (mode === 'pulang' ? 'Pulang' : 'Masuk');
  }));
  closeButton.addEventListener('click', () => { if (!busy) dialog.close(); });
  dialog.addEventListener('close', function () { stopCamera(); clearPhoto(); showError(''); busy = false; retakeButton.disabled = false; closeButton.disabled = false; });
  dialog.addEventListener('cancel', e => { if (busy) e.preventDefault(); else stopCamera(); });
  window.addEventListener('pagehide', stopCamera);
})();

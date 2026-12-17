                                                                                  
(function () {
  'use strict';
  const masuk = document.getElementById('simpkl-selfie-form');
  const pulang = document.getElementById('simpkl-pulang-form');
  if (!masuk && !pulang) return;
  const info = document.getElementById('simpkl-geo-error');
  const selfieError = document.getElementById('simpkl-selfie-error');
  const dialog = document.getElementById('simpkl-selfie-dialog');
  function errorMessage(text) {
    const box = dialog && dialog.open && selfieError ? selfieError : info;
    if (!box) return;
    box.textContent = text;
    box.hidden = false;
  }
  function clearError() {
    [info, selfieError].forEach(box => {
      if (box) {box.hidden = true; box.textContent = '';}
    });
  }
  function locate() {
    return new Promise((resolve, reject) => {
      if (!window.isSecureContext || !navigator.geolocation) {
        reject(new Error('Aktifkan HTTPS untuk menggunakan lokasi GPS saat absensi.'));
        return;
      }
      navigator.geolocation.getCurrentPosition(position => {
        const {latitude, longitude, accuracy} = position.coords;
        if (![latitude, longitude, accuracy].every(Number.isFinite)) {
          reject(new Error('GPS tidak memberikan koordinat yang valid.'));
          return;
        }
        resolve({latitude, longitude, accuracy});
      }, e => {
        const message = e.code === 1 ? 'Izinkan akses lokasi di pengaturan browser.'
          : e.code === 3 ? 'GPS terlalu lama merespons. Coba lagi di area terbuka.'
          : 'Lokasi tidak terdeteksi. Aktifkan GPS lalu coba lagi.';
        reject(new Error(message));
      }, {enableHighAccuracy:true, maximumAge:0, timeout:20000});
    });
  }
  function bind(form) {
    if (!form) return;
    let checking = false;
    form.addEventListener('submit', async (e) => {
      // Submit kedua sudah memiliki lokasi yang diverifikasi pada perangkat.
      if (form.dataset.simpklGeoReady === '1') {
        form.dataset.simpklGeoReady = '0';
        return;
      }
      e.preventDefault();
      if (checking) return;
      checking = true;
      clearError();
      try {
        const coords = await locate();
        for (const [name, value] of Object.entries({
          geo_latitude: coords.latitude.toFixed(7),
          geo_longitude: coords.longitude.toFixed(7),
          geo_accuracy: coords.accuracy.toFixed(2)
        })) {
          let input = form.querySelector(`[name="${name}"]`);
          if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = name; form.appendChild(input); }
          input.value = String(value);
        }
        if (!dialog || !dialog.open) throw new Error('Buka kembali kamera absensi.');
        form.dataset.simpklGeoReady = '1';
        form.requestSubmit();
      } catch (err) {
        errorMessage(err.message || 'Gagal memeriksa lokasi.');
        form.dispatchEvent(new Event('simpkl-geo-failed'));
      } finally {
        checking = false;
      }
    });
  }
  bind(masuk);
  bind(pulang);
})();

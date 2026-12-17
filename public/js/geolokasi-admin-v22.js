(function () {
  'use strict';

  const el = id => document.getElementById(id);
  const lat = el('geo-latitude');
  const lng = el('geo-longitude');
  const radius = el('geo-radius');
  const slider = el('geo-radius-slider');
  const readout = el('geo-radius-readout');
  const summary = el('geo-coordinate-summary');
  const mapElem = el('geo-map');
  const mapError = el('geo-map-error');
  const retry = el('geo-map-retry');
  const scale = el('geo-map-scale');
  const warning = el('geo-radius-notice');
  if (!lat || !lng || !radius || !slider || !mapElem) return;

  const number = input => Number(input.value);
  const pointValid = () => lat.value !== '' && lng.value !== '' &&
    Number.isFinite(number(lat)) && Number.isFinite(number(lng)) &&
    Math.abs(number(lat)) <= 90 && Math.abs(number(lng)) <= 180;
  const clampRadius = raw => Math.max(50, Math.min(50000, Number(raw) || 150));
  // Skala bertahap: presisi tinggi untuk radius kecil, tetap bisa mencapai 50 km.
  const sliderToRadius = value => {
    const x = Math.max(0, Math.min(1000, Number(value) || 0));
    if (x <= 300) return Math.round(50 + (x / 300) * 1950);
    if (x <= 700) return Math.round(2000 + ((x - 300) / 400) * 8000);
    return Math.round(10000 + ((x - 700) / 300) * 40000);
  };
  const radiusToSlider = meters => {
    const m = clampRadius(meters);
    if (m <= 2000) return Math.round((m - 50) / 1950 * 300);
    if (m <= 10000) return Math.round(300 + (m - 2000) / 8000 * 400);
    return Math.round(700 + (m - 10000) / 40000 * 300);
  };
  const getRadius = () => clampRadius(radius.value);
  const format = n => Number(n).toFixed(6);

  let map = null;
  let marker = null;
  let circle = null;
  let tiles = null;
  let mapReady = false;
  let loadTimeout = null;

  const showError = message => {
    mapError.textContent = message;
    mapError.hidden = false;
    mapReady = false;
    mapElem.classList.add('geo-map-unavailable');
  };
  const hideError = () => {
    mapError.hidden = true;
    mapElem.classList.remove('geo-map-unavailable');
  };

  function updateText() {
    const meters = getRadius();
    readout.textContent = meters.toLocaleString('id-ID') + ' m';
    scale.textContent = 'Radius: ' + meters.toLocaleString('id-ID') + ' m';
    summary.textContent = pointValid()
      ? `${format(lat.value)}, ${format(lng.value)}`
      : 'Koordinat belum ditentukan';
    const external = el('geo-open-maps');
    if (external) {
      external.hidden = !pointValid();
      if (pointValid()) external.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(format(lat.value) + ',' + format(lng.value));
      else external.removeAttribute('href');
    }
    if (warning) warning.hidden = meters <= 2000;
    slider.setAttribute('aria-valuetext', meters.toLocaleString('id-ID') + ' meter');
  }

  function setPoint(a, b, focus) {
    lat.value = Number(a).toFixed(7);
    lng.value = Number(b).toFixed(7);
    draw(focus);
  }

  function draw(fit) {
    updateText();
    if (!map) return;
    if (!pointValid()) { if (marker) { map.removeLayer(marker); marker = null; } if (circle) { map.removeLayer(circle); circle = null; } return; }
    const point = [number(lat), number(lng)];
    if (!marker) {
      marker = window.L.marker(point, {
        draggable: mapReady,
        icon: window.L.divIcon({
          className: 'geo-office-pin',
          html: '<span class="geo-pin-shape"></span>',
          iconSize: [30, 36],
          iconAnchor: [15, 35],
        }),
        title: 'Titik kantor',
      }).addTo(map);
      marker.on('dragend', function () {
        const p = marker.getLatLng();
        if (!mapReady) { draw(false); return; }
        selectMode('manual');
        setPoint(p.lat, p.lng, false);
      });
      marker.bindTooltip('Titik kantor', {direction: 'top', offset: [0, -28]});
    } else {
      marker.setLatLng(point);
    }
    if (!circle) {
      circle = window.L.circle(point, {
        radius: getRadius(), color: '#a00d1c', fillColor: '#c4162c',
        fillOpacity: 0.13, weight: 2, interactive: false,
      }).addTo(map);
    } else {
      circle.setLatLng(point);
      circle.setRadius(getRadius());
    }
    if (fit) map.fitBounds(circle.getBounds(), {padding: [48, 48], maxZoom: 17});
  }

  function loadTiles() {
    if (!map) return;
    if (loadTimeout) window.clearTimeout(loadTimeout);
    if (tiles) {
      tiles.off();
      map.removeLayer(tiles);
    }
    mapReady = false;
    if (marker && marker.dragging) marker.dragging.disable();
    hideError();
    const layer = window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      minZoom: 3,
      referrerPolicy: 'strict-origin-when-cross-origin',
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>',
    });
    tiles = layer;
    let loaded = 0;
    let failed = 0;
    function begin() {
      if (tiles !== layer) return;
      loaded = 0;
      failed = 0;
      mapReady = false;
      if (marker && marker.dragging) marker.dragging.disable();
      if (loadTimeout) window.clearTimeout(loadTimeout);
      loadTimeout = window.setTimeout(function () {
        if (tiles === layer && !mapReady) showError('Peta belum tersedia. Gunakan koordinat manual atau muat ulang.');
      }, 10000);
    }
    layer.on('loading', begin);
    layer.on('tileload', function () { if (tiles === layer) loaded++; });
    layer.on('tileerror', function (event) {
      if (tiles !== layer) return;
      failed++;
      if (event.tile) event.tile.style.visibility = 'hidden';
    });
    layer.on('load', function () {
      if (tiles !== layer) return;
      if (loadTimeout) window.clearTimeout(loadTimeout);
      const visibleFailed = layer.getContainer()?.querySelector('.leaflet-tile[style*="visibility: hidden"]');
      if (failed || visibleFailed || !loaded) {
        showError('Peta tidak tersedia. Gunakan koordinat manual atau muat ulang.');
        return;
      }
      mapReady = true;
      hideError();
      if (marker && marker.dragging) marker.dragging.enable();
    });
    begin();
    layer.addTo(map);
  }

  function initMap() {
    updateText();
    if (!window.L) {
      showError('Peta tidak tersedia. Muat ulang halaman atau gunakan koordinat manual.');
      return;
    }
    const defaultPoint = [-6.12, 106.15];
    map = window.L.map(mapElem, {zoomControl: true, scrollWheelZoom: false})
      .setView(pointValid() ? [number(lat), number(lng)] : defaultPoint, pointValid() ? 16 : 11);
    draw(pointValid());
    loadTiles();
    map.on('click', e => { if (!mapReady) return; selectMode('manual'); setPoint(e.latlng.lat, e.latlng.lng, false); });
    window.setTimeout(() => map.invalidateSize(), 200);
    window.setTimeout(() => map.invalidateSize(), 850);
    window.addEventListener('resize', () => map.invalidateSize());
    if (window.ResizeObserver) new ResizeObserver(() => map.invalidateSize()).observe(mapElem);
  }

  slider.value = String(radiusToSlider(getRadius()));
  slider.addEventListener('input', function () {
    radius.value = String(sliderToRadius(slider.value));
    draw(false);
  });
  slider.addEventListener('change', function () { draw(true); });
  radius.addEventListener('input', function () {
    const current = Number(radius.value);
    if (Number.isFinite(current) && current >= 50 && current <= 50000) {
      slider.value = String(radiusToSlider(current));
      updateText();
      if (circle) circle.setRadius(current);
    }
  });
  radius.addEventListener('change', function () {
    radius.value = String(getRadius());
    slider.value = String(radiusToSlider(getRadius()));
    draw(true);
  });
  [lat, lng].forEach(input => input.addEventListener('change', function () {
    draw(true);
  }));
  retry.addEventListener('click', function () {
    if (!map) { initMap(); return; }
    map.invalidateSize();
    loadTiles();
  });
  const form = el('geo-admin-form');
  const link = el('geo-maps-url');
  const fetchButton = el('geo-maps-resolve');
  const save = el('geo-save');
  const feedback = el('geo-maps-feedback');
  const modes = Array.from(form.querySelectorAll('[data-geo-mode]'));
  let mode = 'manual';
  let resolved = '';
  let requestId = 0;
  let busy = false;
  function syncSave() {
    save.disabled = busy || (mode === 'link' && (!link.value.trim() ? !pointValid() : resolved !== link.value.trim()));
  }
  function message(text, error) {
    feedback.textContent = text;
    feedback.hidden = !text;
    feedback.classList.toggle('is-error', Boolean(error));
  }
  function selectMode(next) {
    mode = next;
    requestId++;
    busy = false;
    fetchButton.disabled = false;
    fetchButton.textContent = 'Ambil Lokasi';
    modes.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.geoMode === mode)));
    el('geo-link-fields').hidden = mode !== 'link';
    el('geo-manual-fields').hidden = mode !== 'manual';
    lat.required = lng.required = mode === 'manual';
    if (mode === 'manual') { link.value = ''; resolved = ''; message('', false); }
    syncSave();
  }
  modes.forEach(button => button.addEventListener('click', () => selectMode(button.dataset.geoMode)));
  link.addEventListener('input', () => {
    requestId++;
    busy = false;
    fetchButton.disabled = false;
    fetchButton.textContent = 'Ambil Lokasi';
    resolved = '';
    message('', false);
    syncSave();
  });
  fetchButton.addEventListener('click', async () => {
    const url = link.value.trim();
    if (!url) { message('Masukkan tautan Google Maps.', true); link.focus(); return; }
    const id = ++requestId;
    busy = true;
    resolved = '';
    fetchButton.disabled = true;
    fetchButton.textContent = 'Memuat…';
    message('', false);
    syncSave();
    const abort = new AbortController();
    const timer = setTimeout(() => abort.abort(), 18000);
    try {
      const body = new URLSearchParams({action: 'resolve_maps', maps_url: url, _token: form.querySelector('[name="_token"]').value});
      const response = await fetch(form.action, {method:'POST', body, credentials:'same-origin', headers:{Accept:'application/json'}, signal:abort.signal});
      const result = await response.json();
      if (id !== requestId || mode !== 'link') return;
      if (!response.ok) throw new Error(result.message || 'Tautan tidak dapat dibaca.');
      const a = Number(result.latitude), b = Number(result.longitude);
      if (result.latitude == null || result.longitude == null || result.latitude === '' || result.longitude === '' || !Number.isFinite(a) || !Number.isFinite(b) || Math.abs(a)>90 || Math.abs(b)>180) throw new Error('Koordinat tidak valid.');
      setPoint(a,b,true);
      resolved = url;
      message('Lokasi ditemukan.', false);
    } catch (error) {
      if (id === requestId) message(error.name === 'AbortError' ? 'Waktu permintaan habis. Coba kembali.' : (error instanceof SyntaxError ? 'Tautan belum dapat diproses.' : error.message), true);
    } finally {
      clearTimeout(timer);
      if (id === requestId) { busy = false; fetchButton.disabled = false; fetchButton.textContent = 'Ambil Lokasi'; syncSave(); }
    }
  });
  form.addEventListener('submit', e => {
    if (!pointValid() || save.disabled) { e.preventDefault(); if (mode === 'link') message('Tentukan lokasi terlebih dahulu.', true); }
  });
  selectMode('link');
  updateText();
  initMap();
})();

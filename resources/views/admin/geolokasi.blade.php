@extends('layouts.dashboard')
@section('title', 'Geo Lokasi')
@push('simpkl_page_css')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoTBIrtuUDQonE=" crossorigin="">
<link rel="stylesheet" href="{{ asset('css/geolokasi-v22.css') }}?v=2.2.1">
<link rel="stylesheet" href="{{ asset('css/penyempurnaan-v639.css') }}?v=6.3.9">
<link rel="stylesheet" href="{{ asset('css/geolokasi-admin-v6906.css') }}?v=7.6.0">
@endpush
@section('content')
<div class="page-heading"><h1>Geo Lokasi</h1></div>
<div class="geo-settings-grid">
  <section class="panel geo-editor-panel">
    <h2>Lokasi Absensi</h2>
    <form action="{{ route('admin.geolokasi.update') }}" method="post" id="geo-admin-form">
      @csrf
      <div class="geo-methods" role="group" aria-label="Metode penentuan lokasi">
        <button type="button" data-geo-mode="link" aria-pressed="false">Google Maps</button>
        <button type="button" data-geo-mode="manual" aria-pressed="true">Koordinat Manual</button>
      </div>
      <div id="geo-link-fields" hidden>
        <div class="field">
          <label for="geo-maps-url">Tautan Google Maps</label>
          <div class="geo-link-row">
            <input type="url" id="geo-maps-url" placeholder="Tempel tautan lokasi" autocomplete="off" maxlength="4096">
            <button type="button" class="btn btn-red" id="geo-maps-resolve">Ambil Lokasi</button>
          </div>
        </div>
        <p id="geo-maps-feedback" role="status" aria-live="polite" hidden></p>
      </div>
      <div id="geo-manual-fields" class="geo-manual-grid">
        <div class="field">
          <label for="geo-latitude">Latitude</label>
          <input type="number" step="any" min="-90" max="90" id="geo-latitude" name="latitude" value="{{ old('latitude', $lokasi?->latitude) }}" required>
        </div>
        <div class="field">
          <label for="geo-longitude">Longitude</label>
          <input type="number" step="any" min="-180" max="180" id="geo-longitude" name="longitude" value="{{ old('longitude', $lokasi?->longitude) }}" required>
        </div>
      </div>
      <div class="geo-radius-control">
        <div class="field">
          <label for="geo-radius">Radius Absensi (m)</label>
          <input type="number" step="1" min="50" max="50000" id="geo-radius" name="radius_meter" value="{{ old('radius_meter', $lokasi?->radius_meter ?? 150) }}" required>
        </div>
        <div class="geo-range-row">
          <input type="range" min="0" max="1000" step="1" id="geo-radius-slider" value="0" aria-label="Atur radius absensi">
          <span id="geo-radius-readout">{{ $lokasi?->radius_meter ?? 150 }} m</span>
        </div>
        <p id="geo-radius-notice" class="v639-geo-warning" role="status" hidden>Radius melebihi 2 km. Pastikan sesuai kebijakan absensi.</p>
      </div>
      @if($errors->any())
        <div class="geo-validation" role="alert">{{ $errors->first() }}</div>
      @endif
      <div class="geo-form-footer">
        <span id="geo-coordinate-summary" class="geo-coordinate-summary" aria-live="polite">Koordinat belum ditentukan</span>
        <button class="btn btn-red" id="geo-save" type="submit">Simpan</button>
      </div>
    </form>
  </section>
  <section class="panel geo-map-panel">
    <div class="geo-map-heading">
      <h2>Peta Lokasi</h2>
      <div class="geo-map-actions">
        <a id="geo-open-maps" class="geo-map-external" target="_blank" rel="noopener noreferrer" hidden>Buka Google Maps</a>
        <button type="button" id="geo-map-retry" class="geo-map-retry">Muat Ulang</button>
      </div>
    </div>
    <div class="geo-map-frame">
      <div id="geo-map" role="application" aria-label="Peta lokasi dan radius absensi kantor"></div>
      <div id="geo-map-error" class="geo-map-error" role="alert" hidden>Peta tidak dapat dimuat.</div>
    </div>
    <div class="geo-map-footer"><span id="geo-map-scale">Radius: {{ $lokasi?->radius_meter ?? 150 }} m</span><span>Klik peta untuk memilih titik</span></div>
  </section>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('js/geolokasi-admin-v22.js') }}?v=7.6.0"></script>
@endsection

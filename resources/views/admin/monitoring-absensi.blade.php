@extends('layouts.dashboard')
@section('title', 'Monitoring Absensi')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-attendance-wall.css') }}?v=841">
<script src="{{ asset('js/simpkl-attendance-wall.js') }}?v=841" defer></script>
@endpush
@section('content')
<section class="aw81" data-aw81 data-endpoint="{{ route('admin.monitoring-absensi.data', [], false) }}" aria-labelledby="aw81-title">
  <header class="aw81-header">
    <div><h1 id="aw81-title">Monitoring Absensi</h1><p data-aw-date>—</p></div>
    <div class="aw81-actions">
      <button class="aw81-btn" type="button" data-aw-refresh><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M20 11a8 8 0 1 0-2 6M20 4v7h-7"/></svg>Perbarui</button>
      <button class="aw81-btn" type="button" data-aw-full hidden><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5"/></svg><span data-aw-full-label>Layar penuh</span></button>
    </div>
  </header>
  <div class="aw81-stats" aria-label="Ringkasan absensi hari ini">
    <div><span>Peserta Aktif</span><strong data-aw-count="active">—</strong></div>
    <div><span>Absen Masuk</span><strong data-aw-count="masuk">—</strong></div>
    <div><span>Absen Pulang</span><strong data-aw-count="pulang">—</strong></div>
  </div>
  <div class="aw81-panel">
    <div class="aw81-toolbar">
      <div class="aw81-tabs" role="group" aria-label="Jenis foto absensi">
        <button type="button" data-aw-filter="semua" aria-pressed="true">Semua</button>
        <button type="button" data-aw-filter="masuk" aria-pressed="false">Masuk</button>
        <button type="button" data-aw-filter="pulang" aria-pressed="false">Pulang</button>
      </div>
      <div class="aw81-update"><span>Otomatis setiap 3 menit</span><span data-aw-status role="status">Memuat data...</span></div>
    </div>
    <section class="aw81-group" data-aw-group="masuk" aria-labelledby="aw81-masuk-title" hidden>
      <header class="aw81-group-head"><h2 id="aw81-masuk-title">Foto Absen Masuk</h2><span data-aw-count-group="masuk"></span></header>
      <div class="aw81-grid" data-aw-grid="masuk" aria-label="Foto absen masuk"></div>
      <div class="aw81-empty" data-aw-empty="masuk" hidden></div>
    </section>
    <section class="aw81-group" data-aw-group="pulang" aria-labelledby="aw81-pulang-title" hidden>
      <header class="aw81-group-head"><h2 id="aw81-pulang-title">Foto Absen Pulang</h2><span data-aw-count-group="pulang"></span></header>
      <div class="aw81-grid" data-aw-grid="pulang" aria-label="Foto absen pulang"></div>
      <div class="aw81-empty" data-aw-empty="pulang" hidden></div>
    </section>
    <footer class="aw81-footer" data-aw-footer hidden>
      <span data-aw-range></span>
      <nav aria-label="Halaman foto absensi">
        <button type="button" class="aw81-btn" data-aw-prev aria-label="Halaman sebelumnya">‹</button>
        <span data-aw-page></span>
        <button type="button" class="aw81-btn" data-aw-next aria-label="Halaman berikutnya">›</button>
      </nav>
    </footer>
  </div>
  <dialog class="aw81-dialog" data-aw-dialog aria-labelledby="aw81-photo-title">
    <div class="aw81-dialog-head"><div><h2 id="aw81-photo-title" data-aw-photo-title></h2><p data-aw-photo-info></p></div><button type="button" class="aw81-btn" data-aw-close aria-label="Tutup foto">Tutup</button></div>
    <img data-aw-large alt="Foto bukti absensi">
  </dialog>
  <noscript><p>Aktifkan JavaScript untuk membuka monitoring absensi.</p></noscript>
</section>
@endsection

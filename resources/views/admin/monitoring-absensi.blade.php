@extends('layouts.dashboard')
@section('title', 'Monitoring Absensi')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-attendance-wall.css') }}?v=852">
<script src="{{ asset('js/simpkl-attendance-wall.js') }}?v=852" defer></script>
@endpush
@section('content')
<section class="aw81" data-aw81 data-endpoint="{{ route('admin.monitoring-absensi.data', [], false) }}" aria-labelledby="aw81-title">
  <header class="aw81-header">
    <div><h1 id="aw81-title">Monitoring Absensi</h1><p data-aw-date>Memuat tanggal...</p></div>
    <div class="aw81-actions"><button class="aw81-btn" type="button" data-aw-refresh>Perbarui</button><button class="aw81-btn" type="button" data-aw-full hidden><span data-aw-full-label>Layar penuh</span></button></div>
  </header>
  <div class="aw81-panel">
    <div class="aw81-summary"><div><strong data-aw-count="active">—</strong> Peserta</div><div><strong data-aw-count="masuk">—</strong> Sudah masuk</div><div><strong data-aw-count="pulang">—</strong> Sudah pulang</div><div class="aw81-update"><span>Otomatis setiap 3 menit</span><span data-aw-status role="status">Memuat data...</span></div></div>
    <div class="aw81-toolbar">
      <label>Tanggal<input type="date" data-aw-date-input></label>
      <button type="button" class="aw81-btn aw81-today" data-aw-today>Hari ini</button>
      <label class="aw81-search">Cari peserta<input type="search" placeholder="Nama atau instansi" data-aw-search maxlength="100"></label>
      <label>Status<select data-aw-filter><option value="semua">Semua status</option>@foreach(['Hadir','Terlambat','Alpa','Lupa Absen Masuk','Lupa Absen Pulang','Izin','Sakit','Menunggu Izin','Belum Absen Masuk'] as $status)<option value="{{ $status }}">{{ $status }}</option>@endforeach</select></label>
    </div>
    <div class="aw81-list" data-aw-list></div>
    <div class="aw81-empty" data-aw-empty hidden></div>
    <footer class="aw81-footer" data-aw-footer hidden><span data-aw-range></span><nav aria-label="Halaman peserta"><button type="button" class="aw81-btn" data-aw-prev aria-label="Sebelumnya">‹</button><span data-aw-page></span><button type="button" class="aw81-btn" data-aw-next aria-label="Berikutnya">›</button></nav></footer>
  </div>
  <dialog class="aw81-dialog" data-aw-dialog aria-labelledby="aw81-photo-title"><div class="aw81-dialog-head"><div><h2 id="aw81-photo-title" data-aw-photo-title></h2><p data-aw-photo-info></p></div><button type="button" class="aw81-btn" data-aw-close>Tutup</button></div><img data-aw-large alt="Foto bukti absensi"><p data-aw-photo-error hidden>Foto tidak dapat dimuat.</p></dialog>
  <noscript><p>Aktifkan JavaScript untuk membuka monitoring absensi.</p></noscript>
</section>
@endsection

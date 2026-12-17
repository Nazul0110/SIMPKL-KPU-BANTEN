@extends('layouts.dashboard')
@section('title','Rekap Laporan')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-report-recap.css') }}?v=772">
<script src="{{ asset('js/simpkl-report-recap.js') }}?v=771" defer></script>
@endpush
@section('content')
<div class="pr-wrap">
  <div class="pr-heading">
    <a class="pr-back" href="{{ route('peserta.dashboard') }}" aria-label="Kembali ke beranda"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7M5 12h14"/></svg></a>
    <h1>Laporan Kegiatan</h1>
  </div>
  <nav class="pr-tabs" aria-label="Laporan kegiatan">
    <a href="{{ route('peserta.dashboard') }}#sp66-laporan">Laporan Harian</a>
    <a href="{{ route('peserta.rekap-laporan') }}" aria-current="page">Rekap Laporan</a>
  </nav>
  @if(!$valid)
    <section class="pr-panel pr-empty">Data periode kegiatan belum tersedia.</section>
  @else
    <section class="pr-panel pr-overview" aria-label="Ringkasan laporan">
      <div class="pr-period"><span>Periode kegiatan</span><strong>{{ $participant->tanggal_mulai->locale('id')->translatedFormat('d M Y') }} – {{ $participant->tanggal_selesai->locale('id')->translatedFormat('d M Y') }}</strong></div>
      @if($participant->mulai_digital && $participant->mulai_digital->gt($participant->tanggal_mulai))<p style="font-size:13px;color:#526477">Rekap digital sejak {{ $participant->mulaiPencatatan()->format('d/m/Y') }}. Periode sebelumnya tidak dinilai.</p>@endif
      <form action="{{ route('peserta.rekap-laporan') }}" method="get" class="pr-filter" data-pr-filter>
        <div><label for="pr-periode">Periode rekap</label><select id="pr-periode" name="periode"><option value="all" @selected($period==='all')>Seluruh periode</option>@foreach($months as $value=>$label)<option value="{{ $value }}" @selected($period===$value)>{{ $label }}</option>@endforeach</select></div>
        <button type="submit" class="pr-btn">Tampilkan</button>
      </form>
      <div class="pr-workdays"><h2>Ringkasan</h2><span>{{ $counts['workdays'] }} hari kerja</span></div>
      <div class="pr-stats">
        <div><span>Selesai</span><strong class="pr-green">{{ $counts['final'] }}</strong></div>
        <div><span>Belum diisi</span><strong>{{ $counts['missing'] }}</strong></div>
        <div><span>Draf</span><strong>{{ $counts['draft'] }}</strong></div>
        <div><span>Tidak wajib</span><strong>{{ $counts['exempt'] }}</strong></div>
      </div>
      @if($counts['pending'] || $counts['not_open'] || $counts['legacy'])
        <dl class="pr-other-stats">
          @if($counts['pending'])<div><dt>Menunggu izin</dt><dd>{{ $counts['pending'] }}</dd></div>@endif
          @if($counts['not_open'])<div><dt>Belum dibuka</dt><dd>{{ $counts['not_open'] }}</dd></div>@endif
          @if($counts['legacy'])<div><dt>Laporan lama</dt><dd>{{ $counts['legacy'] }}</dd></div>@endif
        </dl>
      @endif
      @if($counts['final']>0)
        <a class="pr-btn pr-primary" href="{{ route('peserta.rekap-laporan.pdf',['periode'=>$period]) }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></svg> Unduh PDF <span>({{ $counts['final'] }})</span></a>
      @else
        <button type="button" class="pr-btn pr-primary" disabled><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></svg> Unduh PDF</button>
      @endif
    </section>
    <section class="pr-panel pr-list" id="pr-list">
      <header><h2>Daftar Laporan</h2><span>@if($entries->total()){{ $entries->firstItem() }}–{{ $entries->lastItem() }} dari {{ $entries->total() }}@else 0 hari @endif</span></header>
      @forelse($entries as $entry)
        <article class="pr-entry">
          <div class="pr-entry-head">
            <strong>{{ $entry['tanggal']->locale('id')->translatedFormat('l, d M Y') }}</strong>
            <span class="pr-state {{ $entry['report_status']==='Final'?'pr-green':'' }}">{{ $entry['report_status']==='Final'?'Selesai':$entry['report_status'] }}</span>
          </div>
          <div class="pr-meta"><span>{{ $entry['status'] }}@if(($entry['status_extra'] ?? null)==='Lupa Absen Pulang') · Lupa Absen Pulang @endif</span>@if($entry['masuk'] || $entry['pulang'])<span>{{ $entry['masuk'] ?? '—' }} – {{ $entry['pulang'] ?? '—' }} WIB</span>@endif</div>
          @if(filled($entry['laporan_kegiatan']) || $entry['photo_url'])
            <details class="pr-detail"><summary>Lihat laporan</summary><div class="pr-detail-content">@if(filled($entry['laporan_kegiatan']))<p>{{ $entry['laporan_kegiatan'] }}</p>@endif @if($entry['photo_url'])<a href="{{ $entry['photo_url'] }}" target="_blank" rel="noopener noreferrer">Lihat dokumentasi</a>@endif</div></details>
          @endif
          @if($entry['tanggal']->toDateString()===today('Asia/Jakarta')->toDateString() && in_array($entry['report_status'],['Draf','Belum diisi'],true))<a class="pr-edit" href="{{ route('peserta.dashboard') }}#sp66-laporan">Laporan hari ini →</a>@endif
        </article>
      @empty
        <div class="pr-empty">Belum ada laporan pada periode ini.</div>
      @endforelse
      @if($entries->hasPages())
        <nav class="pr-pagination pr-pagebar" aria-label="Halaman laporan">
          @if($entries->onFirstPage())<span class="pr-page-control" aria-disabled="true" aria-label="Halaman sebelumnya"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg></span>@else<a class="pr-page-control" href="{{ $entries->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg></a>@endif
          <span class="pr-page-number">{{ $entries->currentPage() }} / {{ $entries->lastPage() }}</span>
          @if($entries->hasMorePages())<a class="pr-page-control" href="{{ $entries->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></a>@else<span class="pr-page-control" aria-disabled="true" aria-label="Halaman berikutnya"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></span>@endif
        </nav>
      @endif
    </section>
  @endif
</div>
@endsection

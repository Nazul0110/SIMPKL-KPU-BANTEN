@extends('layouts.dashboard')
@section('title', 'Riwayat Absensi')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-kehadiran-v860.css') }}?v=8.6.1">
@endpush
@section('content')
@php
  $todayKey = today('Asia/Jakarta')->toDateString();
  $withinPeriod = $placement?->status === 'diterima' && $placement->tanggal_mulai && $placement->tanggal_selesai;
@endphp
<div class="rh86" id="rh86-history">
  <div class="page-heading rh86-heading">
    <h1>Riwayat Absensi</h1>
    <a class="rh86-recap" href="{{ route('peserta.rekap-laporan', $period ? ['periode'=>$period] : []) }}">
      Rekap Laporan
      <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3 10h14m-6-6 6 6-6 6"/></svg>
    </a>
  </div>
  <section class="rh86-panel" aria-labelledby="rh86-title">
    <header class="rh86-top">
      <div class="rh86-intro">
        <h2 id="rh86-title">Kehadiran</h2>
        <span>{{ $list->total() }} catatan</span>
      </div>
      @if($months->isNotEmpty())
        <form class="rh86-filter" action="{{ route('peserta.riwayat') }}" method="get">
          <label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 11h18"/></svg>
            <select name="periode" aria-label="Bulan dan tahun">
              <option value="">Semua bulan</option>
              @foreach($months as $key=>$caption)
                <option value="{{ $key }}" @selected($key === $period)>{{ $caption }}</option>
              @endforeach
            </select>
          </label>
          <button type="submit">Terapkan</button>
        </form>
      @endif
    </header>
    <div class="rh86-list">
      @forelse($list as $row)
        @php
          $dateKey = $row->tanggal->toDateString();
          $date = $row->tanggal->copy()->locale('id');
          $state = \App\Services\AdminDailyAttendanceService::row($participant, $row, true, false, $dateKey, $todayKey);
          $report = $reportDates->get($dateKey);
          $canOpen = $withinPeriod && $date->betweenIncluded($placement->tanggal_mulai, $placement->tanggal_selesai);
          $late = $row->menit_terlambat > 0 && !$row->lupa_absen_masuk;
          $exempt = in_array($row->status, ['izin','sakit'], true);
          $hasReport = $report || $row->laporan_kegiatan || $row->foto_kegiatan;
        @endphp
        <details class="rh86-day" name="rh86-date">
          <summary>
            <time datetime="{{ $dateKey }}">{{ $date->translatedFormat('D, d M Y') }}</time>
            <span class="rh86-times">
              <span>Masuk <b>{{ $row->jam_masuk?->format('H:i') ?? '—' }}</b></span>
              <span>Pulang <b>{{ $row->jam_pulang?->format('H:i') ?? '—' }}</b></span>
            </span>
            <span class="rh86-status rh86-{{ $state['tone'] }}">{{ $state['extra'] ?: $state['status'] }}</span>
            @if($state['extra'])<span class="rh86-late">Terlambat{{ $late ? ' '.$row->menit_terlambat.' menit' : '' }}</span>@endif
            <svg class="rh86-arrow" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 8 5 5 5-5"/></svg>
          </summary>
          <div class="rh86-body">
            @if($late || $row->pulang_wajib_pada || $row->menit_kurang > 0)
              <div class="rh86-meta">
                @if($late)<span>Terlambat <b>{{ $row->menit_terlambat }} menit</b></span>@endif
                @if($row->pulang_wajib_pada)<span>Target pulang <b>{{ $row->pulang_wajib_pada->format('H:i') }}</b></span>@endif
                @if($row->menit_kurang > 0)<span>Sisa target <b>{{ $row->menit_kurang }} menit</b></span>@endif
              </div>
            @endif
            @if(!$exempt || $row->foto_masuk || $row->foto_pulang)
              <div class="rh86-evidence">
                @foreach(['masuk','pulang'] as $kind)
                  @if($row->{'foto_'.$kind})
                    <a href="{{ route('peserta.riwayat.bukti', [$row, $kind]) }}" target="_blank" rel="noopener noreferrer" aria-label="Lihat foto {{ $kind }} {{ $date->translatedFormat('d F Y') }}">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="9" r="1.5"/><path d="m4 18 5-5 3 3 4-5 5 6"/></svg>
                      Foto {{ $kind }}
                    </a>
                  @else
                    <span>Foto {{ $kind }} <b>—</b></span>
                  @endif
                @endforeach
              </div>
            @endif
            <div class="rh86-report">
              <span>Laporan kegiatan <b>{{ \App\Services\DailyReportWorkflow::status($report, $row, $exempt) }}</b></span>
              @if($canOpen)
                <a href="{{ route('peserta.rekap-laporan', ['periode'=>$date->format('Y-m')]) }}">Lihat rekap →</a>
              @endif
            </div>
            @if(!$canOpen && $hasReport)
              <p>{{ $report?->laporan_kegiatan ?? $row->laporan_kegiatan }}</p>
              @if($report?->foto_kegiatan)
                <a href="{{ route('peserta.laporan-harian.foto', $report) }}" target="_blank" rel="noopener noreferrer">Lihat foto kegiatan</a>
              @elseif($row->foto_kegiatan)
                <a href="{{ route('peserta.riwayat.foto-kegiatan', $row) }}" target="_blank" rel="noopener noreferrer">Lihat foto kegiatan</a>
              @endif
            @endif
          </div>
        </details>
      @empty
        <div class="rh86-empty">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 11h18m-12 5h6"/></svg>
          <strong>{{ $period ? 'Tidak ada catatan pada bulan ini.' : 'Belum ada riwayat absensi.' }}</strong>
          @if($period)<a href="{{ route('peserta.riwayat') }}">Tampilkan semua bulan</a>@endif
        </div>
      @endforelse
    </div>
    @if($list->hasPages())
      <nav class="rh86-pages" aria-label="Halaman riwayat absensi">
        @if($list->onFirstPage())<span aria-disabled="true">Sebelumnya</span>@else<a rel="prev" href="{{ $list->previousPageUrl() }}">Sebelumnya</a>@endif
        <span aria-current="page">{{ $list->currentPage() }} dari {{ $list->lastPage() }}</span>
        @if($list->hasMorePages())<a rel="next" href="{{ $list->nextPageUrl() }}">Berikutnya</a>@else<span aria-disabled="true">Berikutnya</span>@endif
      </nav>
    @endif
  </section>
  @if($reports->total())
    <details id="rh86-archive" class="rh86-panel rh86-archive" @if($reports->currentPage() > 1 || request()->has('laporan_page')) open @endif>
      <summary>Arsip Laporan <span>{{ $reports->total() }} catatan</span><svg class="rh86-arrow" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 8 5 5 5-5"/></svg></summary>
      @foreach($reports as $item)
        <details class="rh86-article" name="rh86-report">
          <summary>{{ $item->tanggal->locale('id')->translatedFormat('d F Y') }} <span>{{ $item->final_pada ? 'Final' : 'Draf' }}</span><svg class="rh86-arrow" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 8 5 5 5-5"/></svg></summary>
          <div class="rh86-body">
            <p>{{ $item->laporan_kegiatan ?: 'Belum ada uraian.' }}</p>
            @if($item->foto_kegiatan)<a href="{{ route('peserta.laporan-harian.foto',$item) }}" target="_blank" rel="noopener noreferrer">Lihat dokumentasi</a>@endif
          </div>
        </details>
      @endforeach
      @if($reports->hasPages())
        <nav class="rh86-pages" aria-label="Halaman arsip laporan">
          @if($reports->onFirstPage())<span aria-disabled="true">Sebelumnya</span>@else<a href="{{ $reports->previousPageUrl() }}">Sebelumnya</a>@endif
          <span aria-current="page">{{ $reports->currentPage() }} dari {{ $reports->lastPage() }}</span>
          @if($reports->hasMorePages())<a href="{{ $reports->nextPageUrl() }}">Berikutnya</a>@else<span aria-disabled="true">Berikutnya</span>@endif
        </nav>
      @endif
    </details>
  @endif
</div>
@endsection

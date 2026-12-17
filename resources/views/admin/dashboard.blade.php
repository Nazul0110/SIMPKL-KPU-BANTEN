@extends('layouts.dashboard')
@section('title', 'Dashboard Admin')
@section('content')
@php($terbaru->loadMissing('user'))
<link rel="stylesheet" href="{{ asset('css/simpkl-dashboard-v42.css') }}?v=4.2.0">
<link rel="stylesheet" href="{{ asset('css/simpkl-dashboard-v49.css') }}?v=4.9.0">
<link rel="stylesheet" href="{{ asset('css/simpkl-dashboard-v65191.css') }}?v=6.5.19.2">
<link rel="stylesheet" href="{{ asset('css/simpkl-dashboard-recent.css') }}?v=1">
                              
<link rel="stylesheet" href="{{ asset('css/simpkl-dashboard-v812.css') }}?v=1">
<div class="simpkl-dashboard-v42 v65191-compact dash812">
    <section class="sa661-only sa661-hero" aria-label="Ruang kerja administrator">
        <div class="sa661-kicker">RUANG KERJA ADMINISTRATOR</div>
        <div class="sa661-person"><span class="sa661-portrait">@if(auth()->user()->profile_photo_path)<img src="{{ route('profil.foto', auth()->user()) }}" alt="">@else<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>@endif</span><div><small>Selamat datang,</small><h1>{{ auth()->user()->name }}</h1><p>Administrator KPU Provinsi Banten</p></div></div>
        <div class="sa661-time"><strong data-sa661-clock>{{ now()->timezone('Asia/Jakarta')->format('H:i:s') }}</strong><small>WIB</small><p>{{ now()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y') }}</p></div>
        <p class="sa661-priority">@if($menunggu > 0)<strong>{{ $menunggu }}</strong> pengajuan menunggu verifikasi.@else Tidak ada pengajuan menunggu verifikasi.@endif</p>
        <a class="sa661-primary" href="{{ route('admin.pengajuan', ['status' => 'menunggu']) }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 13h4l2 3h4l2-3h4M9 8h6"/></svg><span>Periksa Pengajuan</span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg></a>
    </section>
    <nav class="sa661-only sa661-services" aria-label="Akses cepat administrasi">
        <a href="{{ route('admin.pengajuan') }}"><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 13h4l2 3h4l2-3h4M9 8h6"/></svg><b class="sa661-count" data-sa661-count="applications" hidden></b></span><small>Pengajuan Masuk</small></a>
        <a href="{{ route('admin.peserta') }}"><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5"/></svg></span><small>Data Peserta</small></a>
        <a href="{{ route('admin.absensi') }}"><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/></svg></span><small>Absensi Harian</small></a>
        <a href="{{ route('admin.izin.index') }}"><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6m-6 4h6m-6 4h4"/></svg><b class="sa661-count" data-sa661-count="leave" hidden></b></span><small>Pengajuan Izin</small></a>
        <a href="{{ route('admin.laporan') }}"><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h16M7 16V9m5 7V4m5 12v-5"/></svg></span><small>Laporan</small></a>
        <a href="{{ route('admin.sertifikat.index') }}"><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="5"/><path d="m8 13-2 8 6-3 6 3-2-8"/></svg><b class="sa661-count" data-sa661-count="certificates" hidden></b></span><small>Pengajuan Sertifikat</small></a>
        <a href="{{ route('admin.whatsapp') }}"><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a9 9 0 0 1-9 9 9 9 0 0 1-4-.9L3 21l1.4-5A9 9 0 1 1 21 11.5Z"/><path d="M8 12h8"/></svg><b class="sa661-count" data-sa661-count="whatsapp" hidden></b></span><small>Pengaturan WhatsApp</small></a>
        <a href="{{ route('admin.hari-libur') }}"><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m4 4h3m4 0h3m-10 4h3"/></svg></span><small>Kalender Kerja</small></a>
        <a href="#sa661-menu" data-sa661-open-menu><span class="sa661-service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><small>Menu Lainnya</small></a>
    </nav>
    <div class="page-heading v42-heading">
        <div><h1>Dashboard Admin</h1></div>
        <span class="date-pill">{{ now()->translatedFormat('l, d F Y') }}</span>
    </div>

    <div class="stat-grid v42-stat-grid">
        <a class="stat-card v42-metric" href="{{ route('admin.pengajuan') }}" aria-label="Lihat seluruh pengajuan">
            <span class="v42-metric-copy"><span class="stat-label">Total Pengajuan</span><strong>{{ $total }}</strong></span>
            <span class="v42-metric-icon blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg></span>
        </a>
        <a class="stat-card v42-metric" href="{{ route('admin.pengajuan', ['status' => 'menunggu']) }}" aria-label="Lihat pengajuan menunggu verifikasi">
            <span class="v42-metric-copy"><span class="stat-label">Menunggu Verifikasi</span><strong>{{ $menunggu }}</strong></span>
            <span class="v42-metric-icon amber" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        </a>
        <a class="stat-card v42-metric" href="{{ route('admin.peserta', ['status' => 'aktif']) }}" aria-label="Lihat peserta dengan periode belum selesai" title="Periode belum selesai, termasuk yang belum mulai atau akun nonaktif">
            <span class="v42-metric-copy"><span class="stat-label">Peserta Aktif</span><strong>{{ $periodeAktif }}</strong></span>
            <span class="v42-metric-icon green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span>
        </a>
        <a class="stat-card v42-metric" href="{{ route('admin.peserta', ['status' => 'selesai']) }}" aria-label="Lihat peserta dengan periode selesai">
            <span class="v42-metric-copy"><span class="stat-label">Peserta Selesai</span><strong>{{ $periodeSelesai }}</strong></span>
            <span class="v42-metric-icon red" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-4 3-6 7-6s7 2 7 6"/></svg></span>
        </a>
    </div>

    <section class="panel v6519-monitor" aria-labelledby="v6519-monitor-title" data-attendance-live>
        <div class="panel-head v6519-monitor-head">
            <div>
                <h2 id="v6519-monitor-title">Monitoring Kehadiran Hari Ini</h2>
            </div>
            <div class="dash812-monitor-actions">
                <a class="btn btn-outline btn-small v6519-absensi-link" href="{{ route('admin.absensi', ['tanggal' => today()->toDateString()]) }}">Lihat Absensi</a>
                <a class="btn btn-outline btn-small dash812-photo-link" href="{{ route('admin.monitoring-absensi') }}">Monitoring Absensi <span aria-hidden="true">→</span></a>
            </div>
        </div>
        @if($monitor['libur'])
            <p class="v6519-monitor-empty">Hari libur.</p>
        @elseif($monitor['jumlah_peserta'] === 0)
            <p class="v6519-monitor-empty">Tidak ada jadwal kehadiran hari ini.</p>
        @else
            @php($counts = $monitor['dashboard'])
            @php($segments = ['tepat_waktu' => ['Hadir', 'green'], 'terlambat' => ['Terlambat', 'amber'], 'izin_sakit' => ['Izin / Sakit', 'blue'], 'belum_masuk' => ['Belum Absen Masuk', 'red']])
            @php($barSegments = array_merge($segments, ['lupa' => ['Lupa Absen Masuk','red'], 'tidak_hadir' => ['Alpa','red'], 'menunggu' => ['Menunggu Izin','blue']]))
            <div class="v6519-monitor-grid">
                @foreach($segments as $key => $segment)
                    <div class="v6519-monitor-metric v6519-{{ $segment[1] }}">
                        <strong>{{ $counts[$key] }}</strong><span>{{ $segment[0] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="v65191-proportion" role="img" aria-label="Proporsi seluruh peserta terjadwal">
                @foreach($barSegments as $key => $segment)
                    @if($counts[$key] > 0)
                        <span class="v65191-segment-{{ $segment[1] }}" style="flex-grow: {{ (int) $counts[$key] }}" aria-hidden="true"></span>
                    @endif
                @endforeach
            </div>
            <div class="v6519-monitor-footer">
                <span><i class="v6519-dot green" aria-hidden="true"></i> Sudah Masuk <strong>{{ $monitor['dashboard']['tepat_waktu'] + $monitor['dashboard']['terlambat'] }}</strong></span>
                <span title="Belum pulang tidak selalu berarti pelanggaran."><i class="v6519-dot amber" aria-hidden="true"></i> Belum Pulang <strong>{{ $monitor['belum_pulang'] }}</strong></span>
                @if($monitor['lupa'] > 0)
                    <a href="{{ route('admin.absensi', ['tanggal' => today()->toDateString(), 'kondisi' => 'lupa']) }}">Lupa Absen Masuk <strong>{{ $monitor['lupa'] }}</strong></a>
                @endif
                @if($counts['tidak_hadir'] > 0)<a href="{{ route('admin.absensi', ['tanggal' => today()->toDateString(), 'kondisi' => 'tidak_hadir']) }}">Alpa <strong>{{ $counts['tidak_hadir'] }}</strong></a>@endif
                @if($counts['menunggu'] > 0)
                    <a href="{{ route('admin.absensi', ['tanggal' => today()->toDateString(), 'kondisi' => 'menunggu']) }}">Menunggu Izin <strong>{{ $counts['menunggu'] }}</strong></a>
                @endif
            </div>
        @endif
    </section>

    <div class="dash812-overview">
        <section class="dash812-panel" aria-labelledby="dash812-actions">
            <h2 id="dash812-actions">Perlu Tindakan</h2>
            <div class="dash812-action-list">
                @foreach ([['Pengajuan peserta', $menunggu, route('admin.pengajuan', ['status' => 'menunggu'])], ['Pengajuan izin', $izinMenunggu, route('admin.izin.index', ['status' => 'menunggu'])], ['Pengajuan sertifikat', $sertifikatMenunggu, route('admin.sertifikat.index', ['status' => 'diajukan'])]] as $action)
                    <a class="dash812-action" href="{{ $action[2] }}">
                        <span>{{ $action[0] }}</span>
                        <strong class="{{ $action[1] > 0 ? 'dash812-pending' : 'dash812-zero' }}">{{ $action[1] }}</strong>
                        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                @endforeach
            </div>
        </section>
        <section class="dash812-panel" aria-labelledby="dash812-composition">
            <div class="dash812-panel-head">
                <h2 id="dash812-composition">Komposisi Peserta</h2>
                <a class="dash812-link" href="{{ route('admin.peserta', ['status' => 'aktif']) }}">Data Peserta <span aria-hidden="true">→</span></a>
            </div>
            <div class="dash812-types">
                <div><span>Magang</span><strong>{{ $magangPeriodeAktif }}</strong></div>
                <div><span>PKL</span><strong>{{ $pklPeriodeAktif }}</strong></div>
            </div>
        </section>
    </div>
    <section class="panel v42-recent-panel" aria-labelledby="v42-latest-title">
        <div class="panel-head v42-panel-head">
            <h2 id="v42-latest-title">Pengajuan Terbaru</h2>
            <a class="btn btn-outline btn-small v42-all-link" href="{{ route('admin.pengajuan') }}">Lihat Semua <span aria-hidden="true">→</span></a>
        </div>
        <nav class="v49-filter" aria-label="Filter jenis pengajuan terbaru">
            <a href="{{ route('admin.dashboard') }}" class="v49-filter-btn {{ $jenisFilter === null ? 'is-active' : '' }}" {{ $jenisFilter === null ? 'aria-current=page' : '' }}>Semua</a>
            <a href="{{ route('admin.dashboard', ['jenis' => 'Magang']) }}" class="v49-filter-btn {{ $jenisFilter === 'Magang' ? 'is-active' : '' }}" {{ $jenisFilter === 'Magang' ? 'aria-current=page' : '' }}>Magang</a>
            <a href="{{ route('admin.dashboard', ['jenis' => 'PKL']) }}" class="v49-filter-btn {{ $jenisFilter === 'PKL' ? 'is-active' : '' }}" {{ $jenisFilter === 'PKL' ? 'aria-current=page' : '' }}>PKL</a>
        </nav>
        <div class="simpkl-recent-mobile">
            @forelse($terbaru as $p)
                <a class="simpkl-recent-row" href="{{ route('admin.pengajuan.show', $p) }}">
                    <span class="simpkl-recent-avatar v43-user-pic" aria-hidden="true">@if($p->user?->profile_photo_path)<img src="{{ route('profil.foto', $p->user) }}" alt="">@else<img src="{{ asset('images/avatar-user-v43.svg') }}" alt="">@endif</span>
                    <span class="simpkl-recent-copy">
                        <strong>{{ $p->nama }}</strong>
                        <span class="simpkl-recent-instansi">{{ $p->instansi_pendidikan }}</span>
                        <span class="simpkl-recent-kind">{{ $p->jenis }}</span>
                    </span>
                    <span class="simpkl-recent-end">
                        <span class="status status-{{ $p->status }}">{{ $p->status === 'revisi' ? 'Perlu Revisi' : ucfirst($p->status) }}</span>
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                </a>
            @empty
                <p class="simpkl-recent-empty">{{ $jenisFilter ? 'Belum ada pengajuan ' . $jenisFilter . '.' : 'Belum ada pengajuan.' }}</p>
            @endforelse
        </div>
        <div class="table-wrap v42-table-wrap">
            <table class="v42-request-table">
                <thead>
                <tr><th scope="col">Nama Peserta</th><th scope="col">Asal Instansi</th><th scope="col">Kegiatan</th><th scope="col">Status</th><th scope="col" class="v42-action-head">Aksi</th></tr>
                </thead>
                <tbody>
                @forelse($terbaru as $p)
                <tr>
                    <td class="v42-person-cell" data-label="Peserta">
                        <span class="v42-person">
                            <span class="v42-person-avatar v43-user-pic" aria-hidden="true">@if($p->user?->profile_photo_path)<img src="{{ route('profil.foto', $p->user) }}" alt="">@else<img src="{{ asset('images/avatar-user-v43.svg') }}" alt="">@endif</span>
                            <strong>{{ $p->nama }}</strong>
                        </span>
                    </td>
                    <td data-label="Instansi">{{ $p->instansi_pendidikan }}</td>
                    <td data-label="Kegiatan"><span class="v42-type-tag v49-badge {{ $p->jenis === 'PKL' ? 'v49-badge-pkl' : ($p->jenis === 'Magang' ? 'v49-badge-magang' : '') }}">{{ $p->jenis }}</span></td>
                    <td data-label="Status"><span class="status status-{{ $p->status }}">{{ $p->status === 'revisi' ? 'Perlu Revisi' : ucfirst($p->status) }}</span></td>
                    <td class="v42-action-cell" data-label="Aksi"><a class="v42-detail-link" href="{{ route('admin.pengajuan.show', $p) }}">Detail <span aria-hidden="true">→</span></a></td>
                </tr>
                @empty
                <tr><td colspan="5" class="empty-table">{{ $jenisFilter ? 'Belum ada pengajuan ' . $jenisFilter . '.' : 'Belum ada pengajuan.' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
<script src="{{ asset('js/simpkl-attendance-live.js') }}?v=1" defer></script>
@endsection

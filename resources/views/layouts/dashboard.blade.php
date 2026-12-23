<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Dashboard') - SIMPKL KPU Banten</title>
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=6901">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-kpu-v6901.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon-kpu-v6901.png') }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1.0.0">
  <link rel="stylesheet" href="{{ asset('css/reset-admin-v12.css') }}?v=1.2.0">
  <link rel="stylesheet" href="{{ asset('css/jadwal-v17.css') }}?v=1.7.0">
  <link rel="stylesheet" href="{{ asset('css/jadwal-v18.css') }}?v=1.8.0">
  <link rel="stylesheet" href="{{ asset('css/selfie-v20.css') }}?v=2.0.0">
  @stack('simpkl_page_css')
  <link rel="stylesheet" href="{{ asset('css/simpkl-ui-v26.css') }}?v=2.6.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-compact-v27.css') }}?v=2.7.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-sidebar-v33.css') }}?v=3.3.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-sidebar-v34.css') }}?v=3.4.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-sidebar-v35.css') }}?v=3.5.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-profile-v43.css') }}?v=4.3.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-akun-v44.css') }}?v=4.4.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-hari-libur-v45.css') }}?v=4.5.0">
    <link rel="stylesheet" href="{{ asset('css/simpkl-hari-libur-v46.css') }}?v=7.5.0">
    <link rel="stylesheet" href="{{ asset('css/simpkl-akun-v46.css') }}?v=4.6.0">
    <script src="{{ asset('js/simpkl-hari-libur-v46.js') }}?v=4.6.0" defer></script>
  <link rel="stylesheet" href="{{ asset('css/simpkl-ringkas-v47.css') }}?v=4.7.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-dialog-v48.css') }}?v=4.8.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-visual-v6517.css') }}?v=6.5.17">
  <link rel="stylesheet" href="{{ asset('css/simpkl-sidebar-v6518.css') }}?v=6.5.18">
  @if(auth()->user()->role !== 'admin')
    <link rel="stylesheet" href="{{ asset('css/simpkl-peserta-v660.css') }}?v=6.6.0">
  @else
    <link rel="stylesheet" href="{{ asset('css/simpkl-admin-v661.css') }}?v=6.6.1">
  @endif
  <link rel="stylesheet" href="{{ asset('css/simpkl-navigation-v6907.css') }}?v=69073">
  <link rel="stylesheet" href="{{ asset('css/simpkl-activity.css') }}?v=6913">
  @if(auth()->user()->role === 'admin')
    <link rel="stylesheet" href="{{ asset('css/simpkl-responsive-list.css') }}?v=6920">
    @if(request()->routeIs('admin.pengajuan','admin.peserta','admin.peserta.detail','admin.absensi','admin.izin.index','admin.laporan','admin.sertifikat.index'))
      <meta name="simpkl-list-mode" content="{{ \App\Services\ResponsiveList::mobile(request()) ? 'mobile' : 'desktop' }}" data-protect="{{ (session()->get('_flash.old', []) || session()->get('_flash.new', []) || $errors->any()) ? '1' : '0' }}">
    @endif
    <script src="{{ asset('js/simpkl-responsive-list.js') }}?v=6920" defer></script>
  @endif
  <link rel="stylesheet" href="{{ asset('css/simpkl-interface.css') }}?v=6932">
</head>
<body class="dashboard-body simpkl-v6517{{ auth()->user()->role !== 'admin' ? ' sp66-participant' : ' sa661-admin' }}">
@php($admin = auth()->user()->role === 'admin')
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <a href="{{ route($admin ? 'admin.dashboard' : 'peserta.dashboard') }}" class="brand">
      <img src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU"><span><strong>SIMPKL</strong><small>KPU PROVINSI BANTEN</small></span>
    </a>
    <nav class="nav-list" aria-label="Menu utama" @if($admin) data-s18-endpoint="{{ route('admin.sidebar.indicators', [], false) }}" data-aw-account="{{ auth()->id() }}" @endif>
      <a class="nav-link {{ request()->routeIs($admin ? 'admin.dashboard' : 'peserta.dashboard') ? 'active' : '' }}" @if(request()->routeIs($admin ? 'admin.dashboard' : 'peserta.dashboard')) aria-current="page" @endif href="{{ route($admin ? 'admin.dashboard' : 'peserta.dashboard') }}">Dashboard</a>
      @if($admin)
        <span class="sn7-group">Administrasi Peserta</span>
        <a class="nav-link {{ request()->routeIs('admin.pengajuan*') ? 'active' : '' }}" @if(request()->routeIs('admin.pengajuan*')) aria-current="page" @endif href="{{ route('admin.pengajuan') }}"><span class="s18-label">Pengajuan Masuk</span><span class="s18-indicators"><span class="s18-count" data-s18-count="applications" hidden></span></span></a>
        <a class="nav-link {{ request()->routeIs('admin.peserta', 'admin.peserta.detail') ? 'active' : '' }}" @if(request()->routeIs('admin.peserta', 'admin.peserta.detail')) aria-current="page" @endif href="{{ route('admin.peserta') }}">Data Peserta</a>
        <span class="sn7-group">Kehadiran</span>
        <a class="nav-link {{ request()->routeIs('admin.absensi') ? 'active' : '' }}" @if(request()->routeIs('admin.absensi')) aria-current="page" @endif href="{{ route('admin.absensi') }}">Absensi Harian</a>
        <a class="nav-link {{ request()->routeIs('admin.monitoring-absensi*') ? 'active' : '' }}" @if(request()->routeIs('admin.monitoring-absensi*')) aria-current="page" @endif href="{{ route('admin.monitoring-absensi') }}"><span class="s18-label">Monitoring Absensi</span><span class="s18-indicators"><span class="s18-count" data-s18-count="monitoring" hidden></span></span></a>
        <a class="nav-link {{ request()->routeIs('admin.izin*') ? 'active' : '' }}" @if(request()->routeIs('admin.izin*')) aria-current="page" @endif href="{{ route('admin.izin.index') }}"><span class="s18-label">Pengajuan Izin</span><span class="s18-indicators"><span class="s18-count" data-s18-count="leave" hidden></span></span></a>
        <a class="nav-link {{ request()->routeIs('admin.geolokasi*') ? 'active' : '' }}" @if(request()->routeIs('admin.geolokasi*')) aria-current="page" @endif href="{{ route('admin.geolokasi') }}">Geo Lokasi</a>
        <a class="nav-link {{ request()->routeIs('admin.jam-kerja*') ? 'active' : '' }}" @if(request()->routeIs('admin.jam-kerja*')) aria-current="page" @endif href="{{ route('admin.jam-kerja') }}">Pengaturan Waktu Absensi</a>
        <a class="nav-link {{ request()->routeIs('admin.hari-libur*') ? 'active' : '' }}" @if(request()->routeIs('admin.hari-libur*')) aria-current="page" @endif href="{{ route('admin.hari-libur') }}">Kalender Kerja</a>
        <span class="sn7-group">Dokumentasi</span>
        <a class="nav-link {{ request()->routeIs('admin.laporan*') ? 'active' : '' }}" @if(request()->routeIs('admin.laporan*')) aria-current="page" @endif href="{{ route('admin.laporan') }}">Laporan</a>
        <a class="nav-link {{ request()->routeIs('admin.sertifikat.*') ? 'active' : '' }}" @if(request()->routeIs('admin.sertifikat.*')) aria-current="page" @endif href="{{ route('admin.sertifikat.index') }}"><span class="s18-label">Pengajuan Sertifikat</span><span class="s18-indicators"><span class="s18-count" data-s18-count="certificates" hidden></span></span></a>
        <span class="sn7-group">Pengelolaan Sistem</span>
        <a class="nav-link {{ request()->routeIs('admin.aktivitas') ? 'active' : '' }}" @if(request()->routeIs('admin.aktivitas')) aria-current="page" @endif href="{{ route('admin.aktivitas') }}">Aktivitas Sistem</a>
        <a class="nav-link {{ request()->routeIs('admin.whatsapp') ? 'active' : '' }}" @if(request()->routeIs('admin.whatsapp')) aria-current="page" @endif href="{{ route('admin.whatsapp') }}"><span class="s18-label">Pengaturan WhatsApp</span><span class="s18-indicators"><span class="s18-dot" data-s18-connection hidden role="img" aria-label="WhatsApp tidak terhubung" title="WhatsApp tidak terhubung"></span><span class="s18-count" data-s18-count="whatsapp" hidden></span></span></a>
        <a class="nav-link sn7-account {{ request()->routeIs('profil') ? 'active' : '' }}" @if(request()->routeIs('profil')) aria-current="page" @endif href="{{ route('profil') }}">Pengaturan Akun</a>
      @else
        <span class="sn7-group">Kehadiran</span>
        <a class="nav-link {{ request()->routeIs('peserta.riwayat') ? 'active' : '' }}" @if(request()->routeIs('peserta.riwayat')) aria-current="page" @endif href="{{ route('peserta.riwayat') }}">Riwayat Absensi</a>
        <a class="nav-link {{ request()->routeIs('peserta.izin*') ? 'active' : '' }}" @if(request()->routeIs('peserta.izin*')) aria-current="page" @endif href="{{ route('peserta.izin.index') }}">Izin / Sakit</a>
        <a class="nav-link {{ request()->routeIs('peserta.hari-libur*') ? 'active' : '' }}" @if(request()->routeIs('peserta.hari-libur*')) aria-current="page" @endif href="{{ route('peserta.hari-libur') }}">Kalender Kerja</a>
        <span class="sn7-group">Dokumentasi</span>
        <a class="nav-link {{ request()->routeIs('peserta.sertifikat.*') ? 'active' : '' }}" @if(request()->routeIs('peserta.sertifikat.*')) aria-current="page" @endif href="{{ route('peserta.sertifikat.index') }}">Sertifikat</a>
        <span class="sn7-group">Pengaturan</span>
        <a class="nav-link sn7-account {{ request()->routeIs('profil') ? 'active' : '' }}" @if(request()->routeIs('profil')) aria-current="page" @endif href="{{ route('profil') }}">Pengaturan Akun</a>
      @endif
    </nav>
    <div class="sidebar-bottom">
          <!-- SIMPKL v3.4: profil di bawah menu -->
      <div class="sidebar-profile" aria-label="Akun aktif"><span class="avatar">@if(auth()->user()->profile_photo_path)<img src="{{ route('profil.foto', auth()->user()) }}" alt="Foto profil">@else<img src="{{ asset('images/avatar-user-v43.svg') }}" alt="Ikon pengguna">@endif</span><span><strong>{{ auth()->user()->name }}</strong><small>{{ $admin ? 'Administrator' : 'Peserta '.(auth()->user()->pengajuan?->jenis ?? 'magang/PKL') }}</small></span>
        <form class="sidebar-profile-logout" method="post" action="{{ route('logout') }}">@csrf<button class="sidebar-logout-button" aria-label="Keluar Akun" title="Keluar Akun" type="submit"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M13 3h5a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-5"/></svg></button></form>
      </div>
    </div>
  </aside>
  <button type="button" class="s17-menu-backdrop" data-s17-menu-backdrop aria-label="Tutup navigasi" tabindex="-1" hidden></button>
  <div class="page-content">
    @if($admin)
      <header class="sa661-only sa661-header">
        <a class="sa661-brand" href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU"><span><strong>SIMPKL</strong><small>KPU PROVINSI BANTEN</small></span></a>
        <details class="sa661-menu" id="sa661-menu"><summary aria-label="Semua menu administrator"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg></summary><div class="sa661-menu-panel"><div class="sn7-mobile-brand"><img src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU"><span><strong>SIMPKL</strong><small>KPU PROVINSI BANTEN</small></span></div>
<a @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif href="{{ route('admin.dashboard') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10h-6v-6H9v6H3z"/></svg><span>Dashboard</span></a>
<span class="sn7-group">Administrasi Peserta</span>
<a @if(request()->routeIs('admin.pengajuan*')) aria-current="page" @endif href="{{ route('admin.pengajuan') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 13h4l2 3h4l2-3h4M9 8h6"/></svg><span>Pengajuan Masuk</span><b class="sa661-count" data-sa661-count="applications" hidden></b></a>
<a @if(request()->routeIs('admin.peserta', 'admin.peserta.detail')) aria-current="page" @endif href="{{ route('admin.peserta') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5"/></svg><span>Data Peserta</span></a>
<span class="sn7-group">Kehadiran</span>
<a @if(request()->routeIs('admin.absensi')) aria-current="page" @endif href="{{ route('admin.absensi') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/></svg><span>Absensi Harian</span></a>
<a @if(request()->routeIs('admin.monitoring-absensi*')) aria-current="page" @endif href="{{ route('admin.monitoring-absensi') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4m-5-9 3-3 3 3 2-2 2 2"/></svg><span>Monitoring Absensi</span><b class="sa661-count" data-sa661-count="monitoring" hidden></b></a>
<a @if(request()->routeIs('admin.izin*')) aria-current="page" @endif href="{{ route('admin.izin.index') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6m-6 4h6m-6 4h4"/></svg><span>Pengajuan Izin</span><b class="sa661-count" data-sa661-count="leave" hidden></b></a>
<a @if(request()->routeIs('admin.geolokasi*')) aria-current="page" @endif href="{{ route('admin.geolokasi') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><span>Geo Lokasi</span></a>
<a @if(request()->routeIs('admin.jam-kerja*')) aria-current="page" @endif href="{{ route('admin.jam-kerja') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span>Pengaturan Waktu Absensi</span></a>
<a @if(request()->routeIs('admin.hari-libur*')) aria-current="page" @endif href="{{ route('admin.hari-libur') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m4 4h3m4 0h3m-10 4h3"/></svg><span>Kalender Kerja</span></a>
<span class="sn7-group">Dokumentasi</span>
<a @if(request()->routeIs('admin.laporan*')) aria-current="page" @endif href="{{ route('admin.laporan') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h16M7 16V9m5 7V4m5 12v-5"/></svg><span>Laporan</span></a>
<a @if(request()->routeIs('admin.sertifikat.*')) aria-current="page" @endif href="{{ route('admin.sertifikat.index') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="5"/><path d="m8 13-2 8 6-3 6 3-2-8"/></svg><span>Pengajuan Sertifikat</span><b class="sa661-count" data-sa661-count="certificates" hidden></b></a>
<span class="sn7-group">Pengelolaan Sistem</span>
<a @if(request()->routeIs('admin.aktivitas')) aria-current="page" @endif href="{{ route('admin.aktivitas') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v14H4zM7 9h10M7 13h10M7 16h6"/></svg><span>Aktivitas Sistem</span></a>
<a @if(request()->routeIs('admin.whatsapp')) aria-current="page" @endif href="{{ route('admin.whatsapp') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a9 9 0 0 1-9 9 9 9 0 0 1-4-.9L3 21l1.4-5A9 9 0 1 1 21 11.5Z"/><path d="M8 12h8"/></svg><span>Pengaturan WhatsApp</span><b class="sa661-count" data-sa661-count="whatsapp" hidden></b></a>
<a @if(request()->routeIs('profil')) aria-current="page" @endif href="{{ route('profil') }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg><span>Pengaturan Akun</span></a>
<div class="sn7-mobile-profile"><span><strong>{{ auth()->user()->name }}</strong><small>Administrator</small></span></div><form method="post" action="{{ route('logout') }}">@csrf<button type="submit"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3m10-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span>Keluar Akun</span></button></form></div></details>
      </header>
    @endif
    @unless($admin)
      <header class="sp66-header">
        <a class="sp66-brand" href="{{ route('peserta.dashboard') }}"><img src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU"><span><strong>SIMPKL</strong><small>KPU PROVINSI BANTEN</small></span></a>
        <a class="sp66-avatar" href="{{ route('profil') }}" aria-label="Pengaturan akun">@if(auth()->user()->profile_photo_path)<img src="{{ route('profil.foto', auth()->user()) }}" alt="">@else<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>@endif</a>
      </header>
    @endunless
    <header class="topbar">
      <button type="button" class="menu-toggle" data-toggle-menu aria-controls="sidebar" aria-expanded="false" aria-label="Buka navigasi">☰</button>
      <div class="topbar-label">KPU Provinsi Banten</div>
      <span class="s17-top-clock" aria-label="Waktu Jakarta"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span data-s17-clock></span></span>
      
    </header>
    <main class="main-content">
      @if(session('success'))<div class="notice notice-success" data-simpkl-flash="success" role="status">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="notice notice-error" data-simpkl-flash="error" @if($admin) data-simpkl-auto-dismiss @endif role="alert">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="notice notice-error" data-simpkl-flash="error" @if($admin) data-simpkl-auto-dismiss @endif role="alert"><strong>Periksa kembali formulir:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      @yield('content')
    </main>
    @if($admin)
      <nav class="sa661-only sa661-nav" aria-label="Navigasi administrator">
        <a href="{{ route('admin.pengajuan') }}" class="{{ request()->routeIs('admin.pengajuan*') ? 'is-current' : '' }}" @if(request()->routeIs('admin.pengajuan*')) aria-current="page" @endif><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 13h4l2 3h4l2-3h4M9 8h6"/></svg></span><small>Pengajuan</small></a>
        <a href="{{ route('admin.dashboard') }}" class="sa661-nav-home {{ request()->routeIs('admin.dashboard') ? 'is-current' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10h-6v-6H9v6H3z"/></svg></span><small>Beranda</small></a>
        <a href="{{ route('profil') }}" class="{{ request()->routeIs('profil') ? 'is-current' : '' }}" @if(request()->routeIs('profil')) aria-current="page" @endif><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg></span><small>Profil</small></a>
      </nav>
    @endif
    @unless($admin)
      <nav class="sp66-nav" aria-label="Navigasi peserta">
        <a href="{{ route('peserta.riwayat') }}" class="sp66-nav-item {{ request()->routeIs('peserta.riwayat') ? 'is-current' : '' }}" @if(request()->routeIs('peserta.riwayat')) aria-current="page" @endif><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5m4-1v5l3 2"/></svg></span><small>Riwayat</small></a>
        <a href="{{ route('peserta.dashboard') }}" class="sp66-nav-item sp66-nav-home {{ request()->routeIs('peserta.dashboard') ? 'is-current' : '' }}" @if(request()->routeIs('peserta.dashboard')) aria-current="page" @endif><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10h-6v-6H9v6H3z"/></svg></span><small>Beranda</small></a>
        <a href="{{ route('profil') }}" class="sp66-nav-item {{ request()->routeIs('profil') ? 'is-current' : '' }}" @if(request()->routeIs('profil')) aria-current="page" @endif><span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg></span><small>Profil</small></a>
      </nav>
    @endunless


  </div>
</div>
<script src="{{ asset('js/app.js') }}"></script>
<script src="{{ asset('js/absen-pulang-v18.js') }}?v=7.5.1"></script>
<script src="{{ asset('js/selfie-v20.js') }}?v=8.6.0"></script>
<script src="{{ asset('js/geolokasi-absensi-v22.js') }}?v=8.0.0"></script>
  <script src="{{ asset('js/simpkl-dialog-v48.js') }}?v=4.8.0"></script>
  <script src="{{ asset('js/simpkl-interface.js') }}?v=7254" defer></script>
  <script src="{{ asset('js/simpkl-visual-v6517.js') }}?v=6.5.17" defer></script>
  @if($admin)<script src="{{ asset('js/simpkl-sidebar-v6518.js') }}?v=827" defer></script>@endif
  @unless($admin)<script src="{{ asset('js/simpkl-peserta-v660.js') }}?v=6.6.0" defer></script>@endunless
  @if($admin)<script src="{{ asset('js/simpkl-admin-v661.js') }}?v=6.6.1" defer></script>@endif
</body>
</html>

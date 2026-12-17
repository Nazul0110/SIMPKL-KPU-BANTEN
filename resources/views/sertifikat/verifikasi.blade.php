<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>Verifikasi Sertifikat | KPU Provinsi Banten</title>
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=6901">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-kpu-v6901.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon-kpu-v6901.png') }}">
<link rel="stylesheet" href="{{ asset('css/sertifikat-verifikasi-v683.css') }}?v=6831">
</head>
<body>
<header>
    <div class="wrap brand">
        <img src="{{ asset('images/logo-verifikasi-kpu-v6831.png') }}?v=6901" alt="Logo KPU">
        <div><strong>KOMISI PEMILIHAN UMUM</strong><span>PROVINSI BANTEN</span></div>
    </div>
    <section class="hero"><div class="wrap"><h1>Verifikasi Sertifikat</h1><p>Sistem Verifikasi Dokumen KPU Provinsi Banten</p></div></section>
</header>
<main>
@if($data)
    <article class="document" aria-label="Informasi sertifikat">
        <section class="person">
            <div class="eyebrow">SERTIFIKAT PENGHARGAAN</div>
            <h2>{{ $data['nama'] }}</h2>
            <p>{{ $data['instansi'] }}</p>
            <div class="status"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m7.5 12 3 3 6-6"/></svg>Dokumen terdaftar</div>
        </section>
        <section class="details"><h3>Informasi Sertifikat</h3><dl class="fields">
            <div class="field"><dt>Nomor Sertifikat</dt><dd>{{ $data['nomor'] }}</dd></div>
            <div class="field"><dt>Jenis Kegiatan</dt><dd>{{ $data['jenis'] }}</dd></div>
            <div class="field"><dt>Asal Instansi</dt><dd>{{ $data['instansi'] }}</dd></div>
            <div class="field"><dt>Tanggal Terbit</dt><dd>{{ $data['tanggal'] }}</dd></div>
            <div class="field"><dt>Tanggal Mulai</dt><dd>{{ $data['mulai'] }}</dd></div>
            <div class="field"><dt>Tanggal Selesai</dt><dd>{{ $data['selesai'] }}</dd></div>
        </dl></section>
        <section class="signer"><p>Pejabat Penandatangan</p><strong>{{ $data['pejabat'] }}</strong><p class="role">Sekretaris Komisi Pemilihan Umum Provinsi Banten</p></section>
    </article>
@else
    <article class="document invalid"><h2>Sertifikat tidak ditemukan</h2><p>QR tidak terdaftar atau sudah tidak berlaku. Silakan hubungi pengelola SIMPKL KPU Provinsi Banten untuk pemeriksaan.</p></article>
@endif
</main>
<footer><div class="wrap foot"><strong>KPU Provinsi Banten</strong><span>Sistem Informasi Magang &amp; PKL</span></div></footer>
</body>
</html>

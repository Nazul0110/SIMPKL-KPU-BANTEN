@php
    $titles = ['tentang' => 'Tentang SIMPKL', 'privasi' => 'Kebijakan Privasi', 'ketentuan' => 'Ketentuan Layanan'];
    $title = $titles[$section];
    $privacy = [
        ['Pendahuluan', 'Kebijakan ini menjelaskan pemrosesan data pribadi dalam penyelenggaraan SIMPKL oleh KPU Provinsi Banten. Ruang lingkupnya meliputi calon peserta, peserta, dan petugas yang menggunakan layanan sesuai kewenangannya.'],
        ['Informasi yang diproses', 'Informasi yang diperlukan dapat meliputi identitas, data pendidikan, kontak, dokumen pengajuan, data akun, foto dan koordinat kehadiran, catatan izin, laporan, sertifikat, serta catatan aktivitas sistem.'],
        ['Tujuan dan dasar pemrosesan', 'Data digunakan untuk administrasi program, verifikasi, komunikasi, pencatatan kehadiran, dokumentasi, dan keamanan layanan. Dasar pemrosesan ditentukan oleh instansi sesuai ketentuan peraturan perundang-undangan.'],
        ['Akses perangkat dan penyampaian data', 'Kamera dan lokasi digunakan untuk keperluan pencatatan kehadiran dengan izin perangkat. Data dapat diakses petugas berwenang dan diproses melalui penyedia infrastruktur atau komunikasi sejauh diperlukan. Informasi sertifikat tertentu dapat tersedia melalui layanan verifikasi sertifikat.'],
        ['Penyimpanan dan keamanan', 'Pengelolaan data mengikuti kebutuhan administrasi, ketentuan kearsipan, dan pengamanan akses. Masa retensi, penghapusan, serta penanganan insiden ditetapkan oleh instansi sesuai kewajiban yang berlaku.'],
        ['Hak subjek data pribadi', 'Pengguna dapat mengajukan permintaan informasi, akses, pembetulan, dan hak lain sesuai peraturan perundang-undangan. Pemrosesan data pribadi anak memerlukan persetujuan orang tua dan/atau wali sesuai ketentuan hukum.'],
        ['Permintaan dan pengaduan', 'Pertanyaan atau permintaan terkait data pribadi dapat disampaikan melalui kanal resmi KPU Provinsi Banten kepada pengelola program. Kebijakan ini merujuk pada Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.'],
    ];
    $terms = [
        ['Ruang lingkup layanan', 'SIMPKL disediakan untuk mendukung administrasi magang dan praktik kerja lapangan di lingkungan KPU Provinsi Banten. Penggunaan layanan tidak menggantikan ketentuan penyelenggaraan program yang berlaku.'],
        ['Kewajiban pengguna', 'Pengguna wajib menyampaikan informasi yang benar, menjaga kerahasiaan akun, dan menggunakan layanan sesuai kewenangannya. Penggunaan akun pihak lain tanpa izin tidak diperkenankan.'],
        ['Ketertiban penggunaan', 'Pemalsuan dokumen atau catatan kehadiran, manipulasi lokasi, akses tanpa kewenangan, dan tindakan yang mengganggu ketersediaan layanan tidak diperkenankan.'],
        ['Penyelenggaraan program', 'Administrasi kehadiran, izin, pelaporan, dan penerbitan sertifikat mengikuti ketentuan program serta hasil pemeriksaan petugas yang berwenang.'],
        ['Penanganan kendala dan perubahan ketentuan', 'Kendala dapat disampaikan kepada pengelola program. Penanganan dan perubahan ketentuan dilakukan sesuai kewenangan instansi dengan memperhatikan hak pengguna dan peraturan yang berlaku.'],
    ];
    $sections = $section === 'privasi' ? $privacy : $terms;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | SIMPKL KPU Provinsi Banten</title>
    <link rel="icon" href="{{ asset('images/logo-kpu.png') }}">
    <link rel="stylesheet" href="{{ asset('css/simpkl-public-info-v830.css') }}?v=833">
</head>
<body class="sp-public">
<a class="sp-skip" href="#konten">Langsung ke konten</a>
<header class="sp-header">
    <div class="sp-shell sp-header-inner">
        <a class="sp-brand" href="{{ route('public.tentang') }}"><img src="{{ asset('images/logo-kpu.png') }}" alt="Logo KPU" width="36" height="44"><span><strong>SIMPKL</strong><small>KPU PROVINSI BANTEN</small></span></a>
        <nav class="sp-nav" aria-label="Navigasi utama">
            @foreach($titles as $key => $label)
                <a href="{{ route('public.'.$key) }}" @if($section === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <a class="sp-button sp-login" href="{{ route('login') }}">Masuk <span aria-hidden="true">→</span></a>
    </div>
</header>
<main id="konten" class="sp-main sp-shell">
@if($section === 'tentang')
    <section class="sp-hero">
        <div class="sp-hero-copy">
            <p class="sp-kicker">KOMISI PEMILIHAN UMUM PROVINSI BANTEN</p>
            <h1>Tentang SIMPKL</h1>
            <h2>Sistem Informasi Magang dan Praktik Kerja Lapangan</h2>
            <p class="sp-intro">SIMPKL merupakan sarana layanan administrasi bagi pelajar dan mahasiswa yang melaksanakan magang dan praktik kerja lapangan di lingkungan KPU Provinsi Banten. Layanan ini mendukung penyelenggaraan program secara tertib dan terdokumentasi.</p>
            <div class="sp-actions"><a class="sp-button" href="{{ route('pengajuan.create') }}">Ajukan Magang / PKL <span aria-hidden="true">→</span></a><a class="sp-outline" href="{{ route('login') }}">Masuk Peserta</a></div>
        </div>
        <div class="sp-identity"><img src="{{ asset('images/logo-kpu.png') }}" alt="" width="78" height="96"><strong>KPU Provinsi Banten</strong><span>Sekretariat Komisi Pemilihan Umum<br>Provinsi Banten</span></div>
    </section>
    <section class="sp-scope" aria-labelledby="ruang-lingkup">
        <div class="sp-section-heading"><h2 id="ruang-lingkup">Ruang Lingkup Layanan</h2><p>Administrasi program magang dan praktik kerja lapangan.</p></div>
        <div class="sp-service-grid">
            <article><span class="sp-service-number">01</span><h3>Pengajuan</h3><p>Administrasi permohonan dan penetapan peserta sesuai ketentuan instansi.</p></article>
            <article><span class="sp-service-number">02</span><h3>Pelaksanaan</h3><p>Pengelolaan administrasi peserta selama masa pelaksanaan program.</p></article>
            <article><span class="sp-service-number">03</span><h3>Penyelesaian</h3><p>Dokumentasi hasil pelaksanaan dan penyelesaian administrasi program.</p></article>
        </div>
    </section>
    <section class="sp-guidance"><div><h2>Informasi Penggunaan Layanan</h2><p>Penggunaan SIMPKL mengikuti ketentuan program dan tata kelola data pribadi di lingkungan KPU Provinsi Banten.</p></div><div class="sp-guidance-links"><a href="{{ route('public.privasi') }}">Kebijakan Privasi <span aria-hidden="true">→</span></a><a href="{{ route('public.ketentuan') }}">Ketentuan Layanan <span aria-hidden="true">→</span></a></div></section>
@else
    <article class="sp-document">
        <header class="sp-doc-heading"><p class="sp-kicker">SIMPKL · KPU PROVINSI BANTEN</p><h1>{{ $title }}</h1><p>Pengelola: Komisi Pemilihan Umum Provinsi Banten</p><p class="sp-review">Rancangan kebijakan untuk peninjauan instansi.</p></header>
        @foreach($sections as $i => $item)
            <section id="bagian-{{ $i+1 }}" class="sp-doc-section"><h2><span>{{ $i+1 }}.</span> {{ $item[0] }}</h2><p>{{ $item[1] }}</p></section>
        @endforeach
        <div class="sp-doc-links"><a href="{{ route('public.tentang') }}">← Tentang SIMPKL</a><a href="{{ route($section === 'privasi' ? 'public.ketentuan' : 'public.privasi') }}">{{ $section === 'privasi' ? 'Ketentuan Layanan' : 'Kebijakan Privasi' }} →</a></div>
    </article>
@endif
</main>
<footer class="sp-footer"><div class="sp-shell sp-footer-inner"><div><strong>SIMPKL KPU Provinsi Banten</strong><small>© {{ date('Y') }} Komisi Pemilihan Umum Provinsi Banten</small></div><nav aria-label="Navigasi footer">@foreach($titles as $key => $label)<a href="{{ route('public.'.$key) }}">{{ $label }}</a>@endforeach</nav></div></footer>
</body>
</html>

@extends('layouts.auth')
@section('title','Ajukan Magang / PKL - SIMPKL')
@section('content')
<link rel="stylesheet" href="{{ asset('css/simpkl-submission-v724.css') }}?v=724">
<main class="sf-page" aria-labelledby="submission-title">
  <a href="{{ route('login') }}" class="sf-back">← Kembali ke Login</a>
  <header class="sf-header">
    <img src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU" width="48" height="56">
    <div><p class="sf-institution">KPU Provinsi Banten</p><h1 id="submission-title">Pengajuan Magang / PKL</h1><p class="sf-subtitle">Lengkapi data dan surat pengantar sebelum mengirim pengajuan.</p></div>
  </header>
  @if($errors->any())
  <div class="sf-errors" role="alert" data-simpkl-persistent>
    <strong>Pengajuan belum dapat dikirim</strong>
    <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    <p>Periksa kembali isian dan pilih ulang surat pengantar.</p>
  </div>
  @endif
  <p class="sf-required-note"><span class="sf-required">*</span> Wajib diisi</p>
  <form id="submission-form" method="post" action="{{ route('pengajuan.store') }}" enctype="multipart/form-data">@csrf
    <section class="sf-section" aria-labelledby="sf-section-1">
      <div class="sf-section-head"><span class="sf-index">01</span><h2 id="sf-section-1">Identitas peserta</h2></div>
      <div class="sf-grid">
      <div class="sf-field sf-full">
        <label for="submission-nama">Nama lengkap <span class="sf-required">*</span></label>
        <input id="submission-nama" name="nama" value="{{ old('nama') }}" maxlength="180" autocomplete="name" required placeholder="Nama sesuai kartu pelajar / KTM" @error('nama') aria-invalid="true" @enderror>
        
        @error('nama')<span class="sf-field-error" id="error-nama">{{ $message }}</span>@enderror
      </div>
      <div class="sf-field">
        <label for="identity-jenis">Jenis kegiatan <span class="sf-required">*</span></label>
        <select name="jenis" id="identity-jenis" required @error('jenis') aria-invalid="true" @enderror><option value="">Pilih jenis kegiatan</option><option value="PKL" @selected(old('jenis')==='PKL')>PKL</option><option value="Magang" @selected(old('jenis')==='Magang')>Magang</option></select>
        
        @error('jenis')<span class="sf-field-error" id="error-jenis">{{ $message }}</span>@enderror
      </div>
      <div class="sf-field">
        <label for="identity-number"><span id="identity-label">{{ old('jenis') === 'PKL' ? 'NISN' : (old('jenis') === 'Magang' ? 'NIM' : 'NIM / NISN') }}</span> <span class="sf-required">*</span></label>
        <input id="identity-number" name="nis_nim" value="{{ old('nis_nim') }}" maxlength="50" required placeholder="Nomor induk" autocomplete="off" aria-describedby="identity-help" @error('nis_nim') aria-invalid="true" @enderror>
        <small id="identity-help">Magang: NIM. PKL: NISN 10 digit.</small>
        @error('nis_nim')<span class="sf-field-error" id="error-nis_nim">{{ $message }}</span>@enderror
      </div>
      <div class="sf-field sf-full">
        <label for="submission-instansi_pendidikan"><span id="submission-institution-label">Asal sekolah / perguruan tinggi</span> <span class="sf-required">*</span></label>
        <input id="submission-instansi_pendidikan" name="instansi_pendidikan" value="{{ old('instansi_pendidikan') }}" required maxlength="180" placeholder="Nama sekolah atau perguruan tinggi" @error('instansi_pendidikan') aria-invalid="true" @enderror>
        
        @error('instansi_pendidikan')<span class="sf-field-error" id="error-instansi_pendidikan">{{ $message }}</span>@enderror
      </div>
      <div class="sf-field sf-full">
        <label for="submission-jurusan">Jurusan / Program studi <span class="sf-required">*</span></label>
        <input id="submission-jurusan" name="jurusan" value="{{ old('jurusan') }}" required maxlength="180" placeholder="Contoh: Teknik Informatika" @error('jurusan') aria-invalid="true" @enderror>
        
        @error('jurusan')<span class="sf-field-error" id="error-jurusan">{{ $message }}</span>@enderror
      </div>
      </div>
    </section>
    <section class="sf-section" aria-labelledby="sf-section-2">
      <div class="sf-section-head"><span class="sf-index">02</span><h2 id="sf-section-2">Kontak peserta</h2></div>
      <div class="sf-grid">
      <div class="sf-field">
        <label for="wa-primary">WhatsApp utama <span class="sf-required">*</span></label>
        <input id="wa-primary" name="whatsapp" value="{{ old('whatsapp') }}" type="tel" maxlength="25" autocomplete="tel" inputmode="tel" placeholder="081234567890" required @error('whatsapp') aria-invalid="true" @enderror>
        <small>Tujuan notifikasi pengajuan.</small>
        @error('whatsapp')<span class="sf-field-error" id="error-whatsapp">{{ $message }}</span>@enderror
      </div>
      <div class="sf-field">
        <label for="wa-alt">WhatsApp alternatif <span class="sf-optional">(opsional)</span></label>
        <input id="wa-alt" name="whatsapp_alternatif" value="{{ old('whatsapp_alternatif') }}" type="tel" maxlength="25" inputmode="tel" placeholder="085712345678" @error('whatsapp_alternatif') aria-invalid="true" @enderror>
        <small>Gunakan nomor lain milik sendiri.</small>
        @error('whatsapp_alternatif')<span class="sf-field-error" id="error-whatsapp_alternatif">{{ $message }}</span>@enderror
      </div>
      <div class="sf-field sf-full">
        <label for="submission-email">Email <span class="sf-optional">(opsional)</span></label>
        <input id="submission-email" name="email" value="{{ old('email') }}" type="email" maxlength="180" autocomplete="email" placeholder="nama@email.com" @error('email') aria-invalid="true" @enderror>
        
        @error('email')<span class="sf-field-error" id="error-email">{{ $message }}</span>@enderror
      </div>
      </div>
    </section>
    <section class="sf-section" aria-labelledby="sf-section-3">
      <div class="sf-section-head"><span class="sf-index">03</span><h2 id="sf-section-3">Periode kegiatan</h2></div>
      <div class="sf-grid">
      <div class="sf-field">
        <label for="submission-tanggal_mulai">Tanggal mulai <span class="sf-required">*</span></label>
        <input id="submission-tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" type="date" min="{{ date('Y-m-d') }}" required @error('tanggal_mulai') aria-invalid="true" @enderror>
        
        @error('tanggal_mulai')<span class="sf-field-error" id="error-tanggal_mulai">{{ $message }}</span>@enderror
      </div>
      <div class="sf-field">
        <label for="submission-tanggal_selesai">Tanggal selesai <span class="sf-required">*</span></label>
        <input id="submission-tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" type="date" min="{{ date('Y-m-d') }}" required @error('tanggal_selesai') aria-invalid="true" @enderror>
        
        @error('tanggal_selesai')<span class="sf-field-error" id="error-tanggal_selesai">{{ $message }}</span>@enderror
      </div>
      <div class="sf-field sf-full">
        <label for="submission-alasan">Tujuan kegiatan <span class="sf-optional">(opsional)</span></label>
        <textarea id="submission-alasan" name="alasan" rows="3" maxlength="1500" placeholder="Tuliskan tujuan kegiatan secara singkat" @error('alasan') aria-invalid="true" @enderror>{{ old('alasan') }}</textarea>
        
        @error('alasan')<span class="sf-field-error" id="error-alasan">{{ $message }}</span>@enderror
      </div>
      </div>
    </section>
    <section class="sf-section" aria-labelledby="sf-section-4">
      <div class="sf-section-head"><span class="sf-index">04</span><h2 id="sf-section-4">Dokumen persyaratan</h2></div>
      <div class="sf-grid">
      <div class="sf-field sf-full">
        <label for="submission-surat_pengantar">Surat pengantar sekolah / kampus <span class="sf-required">*</span></label>
        <div class="sf-file"><input id="submission-surat_pengantar" name="surat_pengantar" type="file" accept=".pdf,application/pdf" required aria-describedby="submission-file-help" @error('surat_pengantar') aria-invalid="true" @enderror><small id="submission-file-help">Format PDF · Maksimal 4 MB.</small><span id="submission-file-status" role="status"></span></div>
        
        @error('surat_pengantar')<span class="sf-field-error" id="error-surat_pengantar">{{ $message }}</span>@enderror
      </div>
      </div>
    </section>
    <details class="sf-review" id="submission-review" hidden>
      <summary>Periksa ringkasan pengajuan</summary>
      <dl id="submission-review-data"></dl>
    </details>
    <div class="sf-confirm">
      <h2>Konfirmasi pengajuan</h2>
      <label class="sf-consent"><input type="checkbox" name="persetujuan" value="1" @checked(old('persetujuan')) required @error('persetujuan') aria-invalid="true" @enderror><span>Saya menyatakan data yang diberikan benar dan menyetujui pemrosesan data pengajuan serta notifikasi terkait pengajuan melalui WhatsApp. <span class="sf-required">*</span></span></label>
      @error('persetujuan')<span class="sf-field-error">{{ $message }}</span>@enderror
      <p class="simpkl-info-consent">Baca <a href="{{ route('public.privasi') }}" target="_blank" rel="noopener noreferrer">Kebijakan Privasi</a> dan <a href="{{ route('public.ketentuan') }}" target="_blank" rel="noopener noreferrer">Ketentuan Layanan</a> sebelum mengirim pengajuan. Tautan dibuka di tab baru agar isian tetap tersimpan di halaman ini.</p>
      <div class="sf-actions"><a href="{{ route('login') }}" class="sf-button sf-cancel">Batal</a><button type="submit" class="sf-button sf-submit">Kirim Pengajuan</button></div>
    </div>
  </form>
</main>
<script src="{{ asset('js/simpkl-identity-v723.js') }}" defer></script>
<script src="{{ asset('js/simpkl-submission-v724.js') }}?v=724" defer></script>
@include('partials.public-info-footer')
@endsection

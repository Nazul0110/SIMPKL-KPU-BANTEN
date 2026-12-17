@extends('layouts.dashboard')
@section('title', 'Pengaturan Akun')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/profile-crop-v6903.css') }}?v=6.9.0.3">
@endpush
@section('content')
<div class="profile-v43 {{ $user->role === 'admin' ? '' : 'profile-v46-participant-page' }}">
  <div class="page-heading"><div><h1>Pengaturan Akun</h1></div></div>
  <div class="profile-v43-grid">
    <section class="panel profile-v43-photo-panel" aria-label="Foto profil">
      <div class="profile-v43-portrait">
        @if($user->profile_photo_path)
          <img src="{{ route('profil.foto', $user) }}?v={{ optional($user->updated_at)->timestamp }}" alt="Foto profil">
        @else
          <img src="{{ asset('images/avatar-user-v43.svg') }}" alt="Ikon pengguna">
        @endif
      </div>
      <h2>{{ $user->name }}</h2>
      <p>{{ $user->role === 'admin' ? 'Administrator' : 'Peserta '.$user->pengajuan?->jenis }}</p>
      <form action="{{ route('profil.foto.upload') }}" method="POST" enctype="multipart/form-data" class="profile-v43-photo-form" data-profile-crop>
        @csrf
        <label for="photo">Foto Profil</label>
        <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required>
        @error('photo')<small class="profile-v43-error">{{ $message }}</small>@enderror
        <span class="profile-v43-hint">JPG, PNG, WebP · Maksimal 2 MB</span>
        <span id="pc6903-status" role="status" aria-live="polite"></span>
        <button class="btn btn-red" type="submit">Simpan Foto</button>
      </form>
      @if($user->profile_photo_path)
        <form method="POST" action="{{ route('profil.foto.delete') }}" class="profile-v43-delete-form">
          @csrf @method('DELETE')
          <button type="submit" class="btn btn-outline">Hapus Foto</button>
        </form>
      @endif
    </section>

    @if($user->role === 'admin')
    <section class="panel profile-v43-detail-panel" aria-labelledby="profile-heading">
      <div class="profile-v43-heading">
        <h2 id="profile-heading">Informasi Akun</h2>
        
      </div>
      <form method="POST" action="{{ route('profil.saya.update') }}" class="profile-v43-form">
        @csrf @method('PATCH')
        <div class="profile-v43-fields">
          @if($user->role === 'admin')
            <div class="field profile-v43-wide"><label for="name">Nama Admin</label>
              <input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required>
              @error('name')<small class="profile-v43-error">{{ $message }}</small>@enderror
            </div>
            <div class="field"><label>Email Admin</label><input value="{{ $user->email }}" readonly></div>
            <div class="field"><label>Role</label><input value="Administrator" readonly></div>
            <div class="field profile-v43-wide"><label for="whatsapp">Nomor WhatsApp (opsional)</label>
              <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $user->profile_phone) }}" inputmode="tel" placeholder="628xxxxxxxxxx">
              @error('whatsapp')<small class="profile-v43-error">{{ $message }}</small>@enderror
            </div>
          @else
            <div class="field"><label>Nama Lengkap</label><input value="{{ $user->name }}" readonly></div>
            <div class="field"><label>NIM / NISN</label><input value="{{ $user->pengajuan?->nis_nim ?? $user->username }}" readonly></div>
            <div class="field"><label>Jenis Kegiatan</label><input value="{{ $user->pengajuan?->jenis ?? '-' }}" readonly></div>
            <div class="field"><label>Asal Sekolah / Universitas</label><input value="{{ $user->pengajuan?->instansi_pendidikan ?? '-' }}" readonly></div>
            <div class="field profile-v43-wide"><label>Jurusan / Program Studi</label><input value="{{ $user->pengajuan?->jurusan ?? '-' }}" readonly></div>
            <div class="field"><label>Mulai</label><input value="{{ $user->pengajuan?->tanggal_mulai?->format('d/m/Y') ?? '-' }}" readonly></div>
            <div class="field"><label>Selesai</label><input value="{{ $user->pengajuan?->tanggal_selesai?->format('d/m/Y') ?? '-' }}" readonly></div>
            <div class="field"><label for="email">Email (opsional)</label>
              <input type="email" id="email" name="email" value="{{ old('email', $user->email ?? $user->pengajuan?->email) }}" placeholder="nama@email.com">
              @error('email')<small class="profile-v43-error">{{ $message }}</small>@enderror
            </div>
            <div class="field"><label for="whatsapp">Nomor WhatsApp</label>
              <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $user->profile_phone ?? $user->pengajuan?->whatsapp) }}" inputmode="tel" required>
              @error('whatsapp')<small class="profile-v43-error">{{ $message }}</small>@enderror
            </div>
          @endif
        </div>
        <div class="profile-v43-actions"><button class="btn btn-red" type="submit">Simpan Perubahan</button></div>
      </form>
    </section>
    @else
    <section class="panel profile-v43-detail-panel" aria-labelledby="contact-heading">
      <div class="profile-v43-heading"><h2 id="contact-heading">Kontak WhatsApp</h2></div>
      <div class="profile-v43-fields">
        <div class="field"><label>Nomor utama</label><input value="{{ $user->pengajuan?->whatsapp ?? '—' }}" readonly></div>
        <div class="field"><label>Nomor alternatif</label><input value="{{ $user->pengajuan?->whatsapp_alternatif ?? '—' }}" readonly></div>
      </div>
      <p class="profile-v43-hint">Hubungi administrator untuk memperbarui kontak. Notifikasi dikirim ke nomor utama.</p>
    </section>
    @endif
  </div>
  @if($user->role === 'admin')
  <section class="panel profile-v44-security" aria-labelledby="judul-keamanan">
    <h2 id="judul-keamanan">Keamanan Akun</h2>
    <p class="profile-v43-hint">Kelola email login dan pemulihan serta kata sandi dengan verifikasi keamanan.</p>
    <div class="profile-v44-actions"><a class="btn btn-red" href="{{ route('admin.account.security') }}">Kelola Keamanan Akun</a></div>
  </section>
  @else
  <section class="panel profile-v44-security" id="ubah-kata-sandi" aria-labelledby="judul-kata-sandi">
    <h2 id="judul-kata-sandi">Ubah Kata Sandi</h2>
    <form method="POST" action="{{ route('profil.password') }}" autocomplete="on">
      @csrf
      <div class="profile-v44-password-grid">
        <div class="field">
          <label for="current_password">Kata Sandi Saat Ini</label>
          <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
          @error('current_password')<small class="profile-v43-error">{{ $message }}</small>@enderror
        </div>
        <div class="field">
          <label for="password">Kata Sandi Baru</label>
          <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
          @error('password')<small class="profile-v43-error">{{ $message }}</small>@enderror
        </div>
        <div class="field">
          <label for="password_confirmation">Konfirmasi Kata Sandi</label>
          <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
        </div>
      </div>
      <div class="profile-v44-actions"><button type="submit" class="btn btn-red">Simpan Kata Sandi</button></div>
    </form>
  </section>
  @endif
</div>
@if($user->role !== 'admin')
<section class="panel sp66-logout-panel"><form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-outline btn-full"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5m5 5H3m10-9h7v18h-7"/></svg> Keluar Akun</button></form></section>
@endif
<dialog id="pc6903-dialog" aria-labelledby="pc6903-title" aria-describedby="pc6903-description">
  <div class="pc6903-head">
    <h2 id="pc6903-title">Sesuaikan Foto Profil</h2>
    <button type="button" class="pc6903-close" data-pc-cancel aria-label="Tutup">&times;</button>
  </div>
  <div class="pc6903-content">
    <p id="pc6903-description" class="pc6903-description">Geser foto atau gunakan pengatur posisi. Area lingkaran menunjukkan tampilan foto profil.</p>
    <div class="pc6903-frame"><canvas width="512" height="512" aria-label="Pratinjau potongan foto profil"></canvas></div>
    <div class="pc6903-controls">
      <label class="pc6903-control" for="pc6903-zoom">Perbesaran<input id="pc6903-zoom" type="range" min="1" max="3" step="0.01" value="1"></label>
      <label class="pc6903-control" for="pc6903-x">Posisi horizontal<input id="pc6903-x" type="range" min="0" max="100" step="0.1" value="50"></label>
      <label class="pc6903-control" for="pc6903-y">Posisi vertikal<input id="pc6903-y" type="range" min="0" max="100" step="0.1" value="50"></label>
    </div>
    <button type="button" class="pc6903-reset" data-pc-reset>Atur ulang posisi</button>
    <div id="pc6903-error" role="alert"></div>
  </div>
  <div class="pc6903-actions">
    <button type="button" data-pc-cancel>Batal</button>
    <button type="button" data-pc-apply>Gunakan Foto</button>
  </div>
</dialog>
<script src="{{ asset('js/profile-crop-v6903.js') }}?v=6.9.0.3" defer></script>
@endsection

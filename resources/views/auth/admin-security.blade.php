@extends('layouts.dashboard')
@section('title', 'Keamanan Akun')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-admin-security-v826.css') }}?v=826">
@endpush
@section('content')
<div class="as826">
  <div class="page-heading as826-heading"><div><h1>Keamanan Akun</h1></div><a href="{{ route('profil') }}" class="btn btn-outline">Kembali</a></div>
  @if($errors->any())<div class="notice notice-error" role="alert">{{ $errors->first() }}</div>@endif
  <section class="panel as826-summary"><div><h2>Email Administrator</h2><p>Digunakan untuk masuk dan pemulihan akun.</p></div><strong>{{ $user->email }}</strong></section>
  @if($state)
  <section class="panel as826-panel">
    <div class="as826-step">Verifikasi keamanan</div>
    <h2>{{ $state['operation'] === 'email' ? 'Konfirmasi Email Baru' : 'Konfirmasi Kata Sandi Baru' }}</h2>
    <p>Masukkan kode yang dikirim ke email. Kode berlaku 10 menit.</p>
    <form method="POST" action="{{ route('admin.account.confirm') }}" class="as826-form">
      @csrf
      <div class="field"><label for="old_code">Kode email terdaftar</label><input id="old_code" name="old_code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required></div>
      @if($state['operation'] === 'email')
      <div class="field"><label for="new_code">Kode email baru</label><small>{{ $state['email'] }}</small><input id="new_code" name="new_code" type="text" inputmode="numeric" autocomplete="off" maxlength="6" pattern="[0-9]{6}" required></div>
      @else
      <div class="field"><label for="password">Kata sandi baru</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required><small>Minimal 12 karakter, mengandung huruf dan angka.</small></div>
      <div class="field"><label for="password_confirmation">Konfirmasi kata sandi baru</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></div>
      @endif
      <div class="field"><label for="current_password">Kata sandi saat ini</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
      <div class="as826-actions"><button class="btn btn-red" type="submit">Verifikasi dan Simpan</button></div>
    </form>
    <form method="POST" action="{{ route('admin.account.cancel') }}" class="as826-cancel">@csrf<button type="submit" class="btn btn-outline">Batalkan Permintaan</button></form>
  </section>
  @else
  <div class="as826-grid">
    <section class="panel as826-panel">
      <h2>Ubah Email</h2><p>Perubahan memerlukan persetujuan dari email terdaftar dan email baru.</p>
      <form method="POST" action="{{ route('admin.account.begin') }}" class="as826-form">
        @csrf<input type="hidden" name="operation" value="email">
        <div class="field"><label for="new_email">Email baru</label><input id="new_email" name="new_email" type="email" autocomplete="email" maxlength="180" value="{{ old('new_email') }}" required></div>
        <div class="field"><label for="email_password">Kata sandi saat ini</label><input id="email_password" name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="as826-actions"><button class="btn btn-red" type="submit">Kirim Kode Verifikasi</button></div>
      </form>
    </section>
    <section class="panel as826-panel">
      <h2>Ubah Kata Sandi</h2><p>Konfirmasi kata sandi saat ini dan kode verifikasi dari email terdaftar.</p>
      <form method="POST" action="{{ route('admin.account.begin') }}" class="as826-form">
        @csrf<input type="hidden" name="operation" value="password">
        <div class="field"><label for="pw_password">Kata sandi saat ini</label><input id="pw_password" name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="as826-actions"><button class="btn btn-red" type="submit">Kirim Kode Verifikasi</button></div>
      </form>
    </section>
  </div>
  @endif
  <section class="panel as826-help"><h2>Kehilangan akses email?</h2><p>Hubungi pengelola IT KPU untuk pemulihan akun melalui server. Perubahan keamanan mengharuskan Anda masuk kembali.</p></section>
</div>
@endsection

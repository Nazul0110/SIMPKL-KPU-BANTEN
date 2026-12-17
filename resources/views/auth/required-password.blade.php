@extends('layouts.auth')
@section('title', 'Wajib Ganti Password - SIMPKL')
@section('content')
<div class="auth-card slim-card">
  <div class="card-symbol">🔐</div>
  <h1 class="auth-title">Ganti Password Sementara</h1>
  <p class="muted text-center">Buat kata sandi baru untuk melanjutkan.</p>
  <div class="summary-line">NIM / NISN untuk login: <strong>{{ auth()->user()->pengajuan?->nis_nim }}</strong></div>
  <form method="post" action="{{ route('password.wajib.submit') }}" class="form-stack">@csrf
    <div class="field"><label for="temporary_password">PASSWORD SEMENTARA DARI ADMIN</label><input name="temporary_password" id="temporary_password" type="password" required autocomplete="current-password"><small>Masukkan password sementara yang diberikan admin KPU.</small></div>
    <div class="field"><label for="password">PASSWORD BARU</label><input name="password" id="password" type="password" minlength="8" required autocomplete="new-password"><small>Minimal 8 karakter, mengandung huruf dan angka.</small></div>
    <div class="field"><label for="password_confirmation">KONFIRMASI PASSWORD BARU</label><input name="password_confirmation" id="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></div>
    @if($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
    <button class="btn btn-red btn-full" type="submit">Simpan Password &amp; Buka Dashboard →</button>
  </form>
  <form method="post" action="{{ route('logout') }}" style="margin-top:14px">@csrf<button class="btn btn-outline btn-full" type="submit">Keluar Akun</button></form>
</div>
@endsection

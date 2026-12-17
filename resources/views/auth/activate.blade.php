@extends('layouts.auth')
@section('title','Aktivasi Akun - SIMPKL')
@section('content')
<div class="auth-card slim-card">
  <div class="card-symbol">✓</div><h1 class="auth-title">Aktivasi Akun Peserta</h1>
  <p class="muted text-center">Selamat, <strong>{{ $user->name }}</strong>. Pengajuan Anda diterima. Silakan buat kata sandi sendiri untuk mengakses dashboard absensi.</p>
  <div class="summary-line">NIM / NISN untuk login: <strong>{{ $user->pengajuan?->nis_nim }}</strong></div>
  <form method="post" action="{{ route('aktivasi.submit', ['token'=>$token]) }}" class="form-stack">@csrf
    <div class="field"><label for="password">KATA SANDI BARU</label><input type="password" name="password" id="password" minlength="8" required autocomplete="new-password"><small>Minimal 8 karakter, memuat huruf dan angka.</small></div>
    <div class="field"><label for="password_confirmation">KONFIRMASI KATA SANDI</label><input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password"></div>
    @if($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
    <button class="btn btn-red btn-full" type="submit">Aktivasi &amp; Masuk →</button>
  </form>
</div>
@endsection

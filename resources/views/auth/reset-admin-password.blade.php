@extends('layouts.auth')
@section('title', 'Buat Password Admin Baru | SIMPKL KPU Banten')
@section('content')
<main class="login-card">
  <div class="login-head">
    <img class="kpu-logo" src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU">
    <h1>PASSWORD BARU</h1>
    <div class="login-subtitle">AKUN ADMIN SIMPKL</div>
    
  </div>
  @if($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
  <form method="post" action="{{ route('admin.password.update') }}" class="login-form">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="field"><label for="email">EMAIL ADMIN</label><input type="email" name="email" id="email" value="{{ old('email', $email) }}" autocomplete="email" maxlength="180" required></div>
    <div class="field"><label for="password">PASSWORD BARU</label><input type="password" name="password" id="password" autocomplete="new-password" minlength="12" required><small>Minimal 12 karakter, mengandung huruf dan angka.</small></div>
    <div class="field"><label for="password_confirmation">KONFIRMASI PASSWORD BARU</label><input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" minlength="12" required></div>
    <button type="submit" class="btn btn-red btn-full">Simpan Password Baru →</button>
  </form>
  <a class="small-inline-link" href="{{ route('login') }}">← Kembali ke Login</a>
</main>
@include('partials.public-info-footer')
@endsection

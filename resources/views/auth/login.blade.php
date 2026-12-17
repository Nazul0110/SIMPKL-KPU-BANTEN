@extends('layouts.auth')
@section('title', 'Masuk SIMPKL | SIMPKL KPU Banten')
@section('content')
<main class="login-card">
  <div class="login-head">
    <img class="kpu-logo" src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo Komisi Pemilihan Umum">
    <h1>Masuk SIMPKL</h1>
    <div class="login-subtitle">SISTEM INFORMASI MAGANG &amp; PKL</div>
    <p>Komisi Pemilihan Umum Provinsi Banten</p>
  </div>

  <form class="login-form" method="post" action="{{ route('login.submit') }}">
    @csrf
    @if($errors->any())
      <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="field">
      <label for="login">NIM/NISN</label>
      <input id="login" name="login" type="text" autocomplete="username"
             value="{{ old('login') }}" placeholder="Masukkan NIM/NISN"
             maxlength="180" required autofocus>
    </div>
    <div class="field">
      <label for="password">KATA SANDI</label>
      <div class="password-wrap">
        <input id="password" name="password" type="password" autocomplete="current-password"
               placeholder="Masukkan kata sandi" required>
        <button type="button" class="eye-button" data-password-toggle="password" aria-label="Tampilkan kata sandi">
<svg class="simpkl-eye-icon simpkl-eye-off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
  <path d="M9.88 5.09A10.9 10.9 0 0 1 12 4.9c5.4 0 9.4 4.8 10.6 7.1a11.8 11.8 0 0 1-4.3 4.7"/>
  <path d="M6.6 6.6A12 12 0 0 0 1.4 12c1.2 2.3 5.2 7.1 10.6 7.1a11 11 0 0 0 4.4-.9"/>
  <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
  <path d="M3 3l18 18"/>
</svg>
<svg class="simpkl-eye-icon simpkl-eye-on" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
  <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
  <circle cx="12" cy="12" r="3"/>
</svg>
</button>
      </div>
    </div>
    <button class="btn btn-red btn-full login-submit" type="submit">Masuk <span aria-hidden="true">→</span></button>
  </form>

  <a class="btn btn-light btn-full" href="{{ route('pengajuan.create') }}">▤ &nbsp; Ajukan Magang / PKL</a>
</main>
@include('partials.public-info-footer')
@endsection

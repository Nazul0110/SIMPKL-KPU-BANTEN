@extends('layouts.auth')
@section('title', 'Pengajuan Berhasil - SIMPKL')
@section('content')
<main class="auth-card slim-card centered wa-pengajuan-success">
  <div class="wa-success-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
      <path d="m5 12 4.5 4.5L19 7" />
    </svg>
  </div>

  <h1 class="auth-title">Pengajuan Berhasil Dikirim</h1>
  <p class="wa-success-intro">Pengajuan telah terkirim dan menunggu verifikasi.</p>

  <div class="wa-success-info">
    <span class="wa-success-info-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 11.5a8 8 0 0 1-8 8 8.8 8.8 0 0 1-4-.9L3 20l1.4-4.8a8.2 8.2 0 0 1-.4-3.7 8 8 0 1 1 16 0Z" />
        <path d="m9 10 2 2 4-3" />
      </svg>
    </span>
    <div class="wa-success-info-text">
      <strong>Pantau WhatsApp Anda</strong>
      <span>Hasil verifikasi akan diinformasikan melalui nomor WhatsApp yang didaftarkan.</span>
    </div>
  </div>

  <a class="btn btn-red btn-full wa-success-back" href="{{ route('login') }}">
    Kembali ke Login
    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M5 12h14m-6-6 6 6-6 6" />
    </svg>
  </a>
</main>
@endsection

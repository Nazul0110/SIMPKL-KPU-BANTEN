@extends('layouts.auth')
@section('title', 'Pemulihan Akun Administrator | SIMPKL KPU Banten')
@section('content')
<main class="login-card">
  <div class="login-head">
    <img class="kpu-logo" src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU">
    <h1>PEMULIHAN AKUN</h1>
    <div class="login-subtitle">KHUSUS ADMINISTRATOR SIMPKL</div>
    
  </div>
  @if($errors->any())
    <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
  @endif
  <form method="post" action="{{ route('admin.password.email') }}" class="login-form">
    @csrf
    <div class="field">
      <label for="email">EMAIL ADMINISTRATOR</label>
      <input type="email" name="email" id="email" value="{{ old('email') }}"
             autocomplete="email" placeholder="Email terdaftar" maxlength="180" required autofocus>
      <small>Tautan pemulihan bersifat rahasia.</small>
    </div>
    <button type="submit" class="btn btn-red btn-full">Kirim Tautan Pemulihan →</button>
  </form>
  <a class="small-inline-link" href="{{ route('login') }}">← Kembali ke Login</a>
</main>
@include('partials.public-info-footer')
@endsection

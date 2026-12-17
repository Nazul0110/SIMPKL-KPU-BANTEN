@extends('layouts.dashboard')
@section('title','Pengaturan Akun')
@section('content')
<div class="page-heading"><div><h1>Pengaturan Akun</h1></div></div>
@if(auth()->user()->role === 'admin')
<section class="panel narrow-panel"><h2>Keamanan Akun</h2><a class="btn btn-red" href="{{ route('admin.account.security') }}">Kelola Keamanan Akun</a></section>
@else
<section class="panel narrow-panel"><div class="panel-title">Ubah Kata Sandi</div>
<div class="summary-line">{{ auth()->user()->role === 'admin' ? 'Email Admin' : 'NIM / NISN' }}: <strong>{{ auth()->user()->role === 'admin' ? auth()->user()->email : auth()->user()->pengajuan?->nis_nim }}</strong></div>
@if(auth()->user()->role === 'admin')<div class="notice notice-info">Gunakan kata sandi saat ini untuk menggantinya.</div>@endif
<form method="post" action="{{ route('profil.password') }}" class="form-stack">@csrf
  <div class="field"><label>Kata sandi saat ini</label><input name="current_password" type="password" required autocomplete="current-password"></div>
  <div class="field"><label>Kata sandi baru</label><input name="password" type="password" minlength="8" required autocomplete="new-password"></div>
  <div class="field"><label>Konfirmasi kata sandi baru</label><input name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></div>
  <button class="btn btn-red" type="submit">Simpan Kata Sandi</button>
</form></section>
@endif
@endsection

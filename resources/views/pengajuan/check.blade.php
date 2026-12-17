@extends('layouts.auth')
@section('title','Cek Status Pengajuan - SIMPKL')
@section('content')
<div class="auth-card slim-card">
  <div class="card-symbol">⌕</div><h1 class="auth-title">Cek Status Pengajuan</h1>
  
  @if($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
  <form method="post" action="{{ route('pengajuan.cek.proses') }}" class="form-stack">@csrf
    <div class="field"><label>KODE PENGAJUAN</label><input name="kode" value="{{ old('kode') }}" placeholder="SIMPKL-2026-00001" required></div>
    <div class="field"><label>NOMOR WHATSAPP</label><input name="whatsapp" inputmode="tel" autocomplete="tel" value="" placeholder="Ketik nomor WA Anda (contoh: 08xxxxxxxxxx)" required></div>
    <button class="btn btn-red btn-full" type="submit">Lihat Status →</button>
  </form>
  <a class="small-inline-link" href="{{ route('login') }}">← Kembali ke halaman utama</a>
</div>
@endsection

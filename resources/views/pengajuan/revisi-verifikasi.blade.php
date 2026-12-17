@extends('layouts.auth')
@section('title','Verifikasi Perbaikan Pengajuan - SIMPKL')
@section('content')
<div class="form-card">
  <div class="form-intro"><img src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU" width="48"><div><h1>Verifikasi Pemohon</h1><p>Masukkan identitas pada pengajuan awal untuk membuka formulir perbaikan.</p></div></div>
  @if($errors->any())<div class="notice notice-error">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
  <form class="form-stack" method="post" action="{{ route('revisi.langsung.verify',$token) }}">@csrf
    <div class="field"><label>NIM / NISN awal</label><input name="nis_nim" required maxlength="50" autocomplete="off"></div>
    <div class="field"><label>Nomor WhatsApp awal</label><input name="whatsapp" required maxlength="25" inputmode="tel" autocomplete="off"></div>
    <button type="submit" class="btn btn-red btn-full">Lanjutkan Perbaikan</button>
  </form>
  <p class="small-muted">Tautan pribadi. Jangan bagikan kepada orang lain.</p>
</div>
@endsection

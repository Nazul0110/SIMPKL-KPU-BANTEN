@extends('layouts.auth')
@section('title','Perbaikan Berhasil - SIMPKL')
@section('content')
<div class="form-card">
  <div class="form-intro"><img src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU" width="48"><div><h1>Perbaikan Berhasil Dikirim</h1><p>Pengajuan Anda kembali menunggu verifikasi admin KPU Provinsi Banten.</p></div></div>
  <p>Anda tidak perlu mengajukan ulang. Hasil pemeriksaan akan disampaikan melalui WhatsApp sesuai pengaturan notifikasi.</p>
  <a href="{{ route('login') }}" class="btn btn-red btn-full">Kembali ke halaman utama</a>
</div>
@endsection

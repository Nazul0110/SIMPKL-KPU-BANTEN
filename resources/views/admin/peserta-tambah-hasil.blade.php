@extends('layouts.dashboard')
@section('title','Peserta Berhasil Ditambahkan')
@section('content')
<div class="page-heading"><h1>Peserta berhasil ditambahkan</h1></div>
<section class="panel" style="padding:24px">
<p>Peserta dapat melakukan aktivasi akun melalui tautan yang dikirimkan ke WhatsApp.</p>
<a class="btn btn-primary" href="{{ route('admin.peserta') }}">Kembali ke Data Peserta</a>
</section>
@endsection

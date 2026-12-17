@extends('layouts.dashboard')
@section('title','Tambah Peserta')
@section('content')
<style>
.pt842{max-width:920px;margin:auto}.pt842 .page-heading{margin-bottom:18px}.pt842 form{padding:24px}.pt842 h2{font-size:16px;margin:0 0 14px;color:#243b53}.pt842 section+section{border-top:1px solid #e1e6eb;margin-top:24px;padding-top:22px}.pt842-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 20px}.pt842 label{display:flex;flex-direction:column;gap:6px;font-size:13px;font-weight:650;color:#43556a}.pt842 input,.pt842 select{width:100%;min-height:42px;border:1px solid #cfd8e3;border-radius:8px;padding:10px;font:inherit;background:#fff;color:#243b53}.pt842 small{font-size:12px;font-weight:400;color:#617288;line-height:1.5}.pt842 .pt842-wide{grid-column:1/-1}.pt842 .pt842-check{display:flex;flex-direction:row;align-items:flex-start;font-weight:500;line-height:1.5}.pt842 .pt842-check input{width:18px;min-height:18px;flex-shrink:0;margin-top:2px}.pt842 .pt842-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:24px;padding-top:20px;border-top:1px solid #e1e6eb}.pt842 .pt842-error{color:#a21e35;font-size:12px}.pt842 .pt842-info{margin:0 0 18px;color:#53667c;font-size:13px;line-height:1.6}@media(max-width:640px){.pt842 form{padding:16px}.pt842-grid{grid-template-columns:1fr}.pt842 .pt842-actions{flex-wrap:wrap}}
</style>
<div class="pt842">
<a class="p20-back" href="{{ route('admin.peserta') }}">&larr; Data Peserta</a>
<div class="page-heading"><div><h1>Tambah Peserta</h1><p>Registrasi peserta Magang/PKL yang sudah diterima dan sedang menjalani kegiatan. Peserta membuat kata sandi sendiri melalui tautan aktivasi WhatsApp.</p></div></div>
<form class="panel" method="post" action="{{ route('admin.peserta.simpan') }}" enctype="multipart/form-data">
@csrf
@if($errors->any())<div class="notice notice-error" role="alert">Periksa kembali data yang belum sesuai.</div>@endif
<section><h2>Identitas Peserta</h2><div class="pt842-grid">
<label>Nama lengkap<input name="nama" required maxlength="180" value="{{ old('nama') }}">@error('nama')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label>NIM/NISN<input name="nis_nim" required maxlength="50" value="{{ old('nis_nim') }}">@error('nis_nim')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label>Jenis kegiatan<select name="jenis"><option value="Magang" @selected(old('jenis')==='Magang')>Magang</option><option value="PKL" @selected(old('jenis')==='PKL')>PKL</option></select>@error('jenis')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label>Asal instansi pendidikan<input name="instansi_pendidikan" required maxlength="180" value="{{ old('instansi_pendidikan') }}">@error('instansi_pendidikan')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label>Jurusan<input name="jurusan" required maxlength="180" value="{{ old('jurusan') }}">@error('jurusan')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label>Email (opsional)<input type="email" name="email" maxlength="180" value="{{ old('email') }}">@error('email')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label>Nomor WhatsApp<input type="tel" name="whatsapp" required maxlength="25" value="{{ old('whatsapp') }}">@error('whatsapp')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label>WhatsApp alternatif (opsional)<input type="tel" name="whatsapp_alternatif" maxlength="25" value="{{ old('whatsapp_alternatif') }}">@error('whatsapp_alternatif')<span class="pt842-error">{{ $message }}</span>@enderror</label>
</div></section>
<section><h2>Periode Pelaksanaan</h2><p class="pt842-info">Periode asli digunakan untuk sertifikat. Absensi dan laporan digital dihitung sejak tanggal mulai pencatatan.</p><div class="pt842-grid">
<label>Tanggal mulai magang/PKL<input type="date" name="tanggal_mulai" required max="{{ today()->toDateString() }}" value="{{ old('tanggal_mulai') }}">@error('tanggal_mulai')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label>Tanggal selesai<input type="date" name="tanggal_selesai" required min="{{ today()->toDateString() }}" value="{{ old('tanggal_selesai') }}">@error('tanggal_selesai')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label class="pt842-wide">Mulai absensi digital<input type="date" name="mulai_digital" required min="{{ today()->toDateString() }}" value="{{ old('mulai_digital',today()->addDay()->toDateString()) }}"><small>Pilih hari ini hanya jika batas absen masuk belum lewat. Hari sebelumnya tidak dihitung sebagai alpa atau laporan kosong.</small>@error('mulai_digital')<span class="pt842-error">{{ $message }}</span>@enderror</label>
</div></section>
<section><h2>Dokumen & Konfirmasi</h2><div class="pt842-grid">
<label class="pt842-wide">Surat pengantar (PDF, maks. 4 MB)<input type="file" name="surat_pengantar" accept="application/pdf,.pdf" required>@error('surat_pengantar')<span class="pt842-error">{{ $message }}</span>@enderror</label>
<label class="pt842-wide pt842-check"><input type="checkbox" name="persetujuan" value="1" required @checked(old('persetujuan'))><span>Saya telah memverifikasi penerimaan peserta, periode asli, dan persetujuan peserta atas pengelolaan data serta notifikasi sesuai kebijakan SIMPKL.</span></label>@error('persetujuan')<span class="pt842-error">{{ $message }}</span>@enderror
</div></section>
<div class="pt842-actions"><a class="btn btn-outline" href="{{ route('admin.peserta') }}">Batal</a><button class="btn btn-primary" type="submit">Simpan Peserta</button></div>
</form></div>
@endsection

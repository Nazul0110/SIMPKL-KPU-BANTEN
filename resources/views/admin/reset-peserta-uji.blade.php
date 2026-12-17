@extends('layouts.dashboard')
@section('title','Reset Peserta Uji')
@section('content')
<style>
.sim656-reset{max-width:690px;margin:0 auto}.sim656-reset .sim656-data{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin:0 0 18px;padding:15px;border:1px solid #e5eaf1;background:#f7f9fb;border-radius:10px}.sim656-data small{display:block;color:#75849b;font-size:11px;margin-bottom:5px}.sim656-data strong{font-size:13px;color:#203451}.sim656-warning{background:#fff6f5;border:1px solid #f1d6d6;color:#8f283b;border-radius:9px;padding:13px 15px;margin-bottom:18px;font-size:12px;line-height:1.6}.sim656-check{display:flex;align-items:flex-start;gap:9px;margin-top:16px;font-size:12px;line-height:1.5;color:#46556c}.sim656-check input{width:auto;margin-top:3px;flex-shrink:0}.sim656-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:22px}.sim656-reset .field{margin-bottom:14px}.sim656-reset .btn-danger-local{background:#a9102c;color:#fff;border:1px solid #a9102c;border-radius:8px;padding:11px 18px;font-weight:700;cursor:pointer}.sim656-reset .btn-danger-local:disabled{opacity:.45;cursor:not-allowed}@media(max-width:520px){.sim656-reset .sim656-data{grid-template-columns:1fr}.sim656-actions>*{flex:1;text-align:center}}
</style>
<div class="page-heading"><div><h1>Reset Peserta Uji</h1></div><a class="btn btn-outline" href="{{ route('admin.peserta') }}">Kembali</a></div>
<section class="panel sim656-reset">
  <div class="panel-head"><h2>Konfirmasi Reset</h2></div>
  <div class="sim656-data">
    <div><small>Peserta</small><strong>{{ $peserta->name }}</strong></div>
    <div><small>NIM/NISN</small><strong>{{ $peserta->pengajuan->nis_nim }}</strong></div>
    <div><small>Jenis Kegiatan</small><strong>{{ $peserta->pengajuan->jenis }}</strong></div>
    <div><small>Status Akun</small><strong>{{ $peserta->is_active ? 'Aktif' : 'Nonaktif' }}</strong></div>
  </div>
  @if($peserta->is_active || !$peserta->manual_deactivated_at || !$peserta->manual_deactivated_by)
    <div class="sim656-warning">Nonaktifkan akun secara manual melalui Kelola Akun sebelum melakukan reset.</div>
  @else
    <div class="sim656-warning"><strong>Khusus data pengujian.</strong> Akun, pengajuan, absensi, izin, dan laporan peserta ini akan dihapus dari data aktif. Backup terenkripsi dibuat terlebih dahulu. Data sertifikat tidak dapat direset. Catatan audit pengiriman tetap tersimpan.</div>
    <form method="post" action="{{ route('admin.peserta.reset-uji.proses', $peserta) }}" autocomplete="off">
      @csrf
      <div class="field"><label for="sim656-nis">Konfirmasi NIM/NISN</label><input id="sim656-nis" name="konfirmasi_nis" type="text" required maxlength="60" autocomplete="off"></div>
      <div class="field"><label for="sim656-word">Ketik RESET UJI</label><input id="sim656-word" name="konfirmasi_reset" type="text" required maxlength="20" autocomplete="off"></div>
      <div class="field"><label for="sim656-password">Kata Sandi Admin</label><input id="sim656-password" name="password" type="password" required autocomplete="current-password"></div>
      <label class="sim656-check"><input type="checkbox" name="data_uji" value="1" required><span>Saya memastikan akun ini hanya digunakan untuk pengujian, bukan data peserta resmi.</span></label>
      <div class="sim656-actions"><a class="btn btn-outline" href="{{ route('admin.peserta') }}">Batal</a><button type="submit" class="btn-danger-local">Reset Data Uji</button></div>
    </form>
  @endif
</section>
@endsection

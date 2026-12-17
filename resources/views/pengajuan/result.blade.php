@extends('layouts.auth')
@section('title','Hasil Pengajuan - SIMPKL')
@section('content')
<div class="auth-card result-card">
  <div class="card-symbol">▤</div><h1 class="auth-title">Status Pengajuan Anda</h1>
  <div class="status-center"><span class="status status-{{ $pengajuan->status }}">{{ ucfirst($pengajuan->status) }}</span></div>
  <div class="detail-grid">
    <div><small>Kode pengajuan</small><strong>{{ $pengajuan->kode }}</strong></div>
    <div><small>Nama pemohon</small><strong>{{ $pengajuan->nama }}</strong></div>
    <div><small>Asal instansi</small><strong>{{ $pengajuan->instansi_pendidikan }}</strong></div>
    <div><small>Periode diajukan</small><strong>{{ $pengajuan->tanggal_mulai->format('d/m/Y') }} – {{ $pengajuan->tanggal_selesai->format('d/m/Y') }}</strong></div>
  </div>
  @if($pengajuan->catatan_admin)<div class="notice notice-info"><strong>Catatan admin:</strong><p>{{ $pengajuan->catatan_admin }}</p></div>@endif
  @if($pengajuan->status === 'diterima')
    <div class="notice notice-success">Pengajuan diterima. Periksa WhatsApp untuk aktivasi akun.</div>
  @elseif($pengajuan->status === 'menunggu')
    <div class="notice notice-info">Menunggu verifikasi admin.</div>
  @elseif($pengajuan->status === 'revisi')
    <div class="notice notice-info">Perbaiki pengajuan sesuai catatan admin.</div>
    <form method="post" action="{{ route('pengajuan.revisi') }}" enctype="multipart/form-data" class="form-stack">@csrf
      <div class="form-grid"><div class="field"><label>Mulai</label><input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $pengajuan->tanggal_mulai->format('Y-m-d')) }}" required></div><div class="field"><label>Selesai</label><input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $pengajuan->tanggal_selesai->format('Y-m-d')) }}" required></div></div>
      <div class="field"><label>Ganti surat pengantar (opsional)</label><input type="file" name="surat_pengantar" accept=".pdf,application/pdf"><small>PDF maksimal 4 MB.</small></div>
      @if($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
      <button class="btn btn-red" type="submit">Kirim Perbaikan →</button>
    </form>
  @else
    <div class="notice notice-info">Pengajuan ditolak.</div>
  @endif
  <div class="notice notice-info">
    <strong>Notifikasi WhatsApp</strong>
    @if(!$waTerakhir)
      <p>Belum ada notifikasi.</p>
    @elseif($waTerakhir->status === 'simulasi')
      <p>Belum terkirim (mode simulasi).</p>
    @elseif($waTerakhir->status === 'gagal')
      <p>WhatsApp gagal dikirim. Hubungi admin jika diperlukan.</p>
    @else
      <p>Sedang diproses layanan WhatsApp.</p>
    @endif
  </div>
  <a class="small-inline-link" href="{{ route('login') }}">← Kembali ke halaman utama</a>
</div>
@endsection

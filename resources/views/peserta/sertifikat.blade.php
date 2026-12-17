@extends('layouts.dashboard')
@section('title','Sertifikat')
@push('simpkl_page_css')<link rel="stylesheet" href="{{ asset('css/simpkl-sertifikat-v650.css') }}?v=6.5.15">@endpush
@section('content')
<div class="page-heading"><div><h1>Sertifikat</h1></div></div>
<div class="s65-wrap">
<section class="panel s65-card">
  <div class="s65-section-head"><h2>Pengajuan Sertifikat</h2><span class="s65-tag">{{ $pengajuan?->jenis ?? 'Magang / PKL' }}</span></div>
  @if(!$pengajuan)
    <p class="s65-muted">Data kepesertaan belum tersedia.</p>
  @else
    <div class="s65-info">
      <div><small>Nama Peserta</small><strong>{{ $pengajuan->nama }}</strong></div>
      <div><small>NIM / NISN</small><strong>{{ $pengajuan->nis_nim }}</strong></div>
      <div><small>Instansi Pendidikan</small><strong>{{ $pengajuan->instansi_pendidikan }}</strong></div>
      <div><small>Periode</small><strong>{{ $pengajuan->tanggal_mulai?->format('d/m/Y') }} – {{ $pengajuan->tanggal_selesai?->format('d/m/Y') }}</strong></div>
    </div>
    @if($sertifikat)
      <div class="s65-result">
        <div><small>Status</small><strong>{{ $sertifikat->status==='diterbitkan' ? 'Diterbitkan' : 'Diproses' }}</strong></div>
        <div><small>Tanggal Pengajuan</small><strong>{{ $sertifikat->requested_at?->format('d/m/Y') }}</strong></div>
        @if($sertifikat->status==='diterbitkan')
          <div><small>Nomor Sertifikat</small><strong>{{ $sertifikat->nomor_surat }}</strong></div>
          @if($lastRevision)
          <div><small>Terakhir diperbarui</small><strong>{{ \Illuminate\Support\Carbon::parse($lastRevision)->format('d/m/Y H:i') }} WIB</strong></div>
          @endif
          <div class="s65-actions"><a class="s65-btn" href="{{ route('peserta.sertifikat.download',$sertifikat) }}">Unduh Sertifikat PDF</a></div>
        @else
          <p class="s65-muted">Sertifikat sedang disiapkan oleh admin.</p>
        @endif
      </div>
    @elseif($eligible)
      <form method="post" action="{{ route('peserta.sertifikat.submit') }}">@csrf
        <p class="s65-muted">Masa kegiatan Anda telah selesai.</p>
        <button class="s65-btn" type="submit">Ajukan Sertifikat</button>
      </form>
    @else
      <div class="s65-soft">Pengajuan tersedia setelah masa kegiatan berakhir.</div>
    @endif
  @endif
</section>
</div>
@endsection

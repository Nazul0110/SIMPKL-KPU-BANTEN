@extends('layouts.dashboard')
@section('title','Pengajuan Sertifikat')
@push('simpkl_page_css')<link rel="stylesheet" href="{{ asset('css/simpkl-sertifikat-v650.css') }}?v=6.5.15">@endpush
@section('content')
<div class="page-heading"><h1>Pengajuan Sertifikat</h1></div>
<div class="s65-wrap">
<details class="panel s65-card" style="margin-bottom:16px"><summary style="cursor:pointer;font-weight:700">Pengaturan Sekretaris</summary>
<form method="post" action="{{ route('admin.sertifikat.settings') }}" style="margin-top:16px">@csrf
<div class="s65-form">
<label>Nama Sekretaris<input name="nama" required maxlength="150" value="{{ old('nama',$settings?->nama) }}"></label>
<label>Pangkat / Golongan<input name="pangkat" maxlength="100" value="{{ old('pangkat',$settings?->pangkat) }}"></label>
<label>NIP<input name="nip" maxlength="50" value="{{ old('nip',$settings?->nip) }}"></label>
</div>
<p>Jabatan: Sekretaris Komisi Pemilihan Umum Provinsi Banten. Perubahan tidak mengubah sertifikat yang telah diterbitkan.</p>
<button class="s65-btn" type="submit">Simpan Pengaturan</button>
</form></details>
<nav class="s65-tabs" aria-label="Filter pengajuan">
  <a href="{{ route('admin.sertifikat.index') }}" @class(['active'=>$status==='semua'])>Semua</a>
  <a href="{{ route('admin.sertifikat.index',['status'=>'diajukan']) }}" @class(['active'=>$status==='diajukan'])>Diproses <span>{{ $counts['diajukan'] }}</span></a>
  <a href="{{ route('admin.sertifikat.index',['status'=>'diterbitkan']) }}" @class(['active'=>$status==='diterbitkan'])>Diterbitkan <span>{{ $counts['diterbitkan'] }}</span></a>
</nav>
<section class="panel s65-card">
  <div class="s65-section-head"><h2>Daftar Pengajuan</h2><span class="s65-counter">{{ $records->total() }} pengajuan</span></div>
  <div class="s65-table-scroll"><table class="s65-table" data-rl-table><thead><tr><th>Peserta</th><th>Jenis</th><th>Periode</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($records as $row)<tr>
      <td><strong>{{ $row->pengajuan?->nama ?? 'Peserta' }}</strong><small>{{ $row->pengajuan?->nis_nim }}</small></td>
      <td>{{ $row->pengajuan?->jenis }}</td>
      <td>{{ $row->pengajuan?->tanggal_mulai?->format('d/m/Y') }} – {{ $row->pengajuan?->tanggal_selesai?->format('d/m/Y') }}</td>
      <td><span @class(['s65-status','done'=>$row->status==='diterbitkan'])>{{ $row->status==='diterbitkan' ? 'Diterbitkan' : 'Diproses' }}</span></td>
      <td><a class="s65-action" href="{{ route('admin.sertifikat.show',$row) }}">Kelola</a></td>
    </tr>@empty<tr><td colspan="5" class="s65-empty">Belum ada pengajuan sertifikat.</td></tr>@endforelse
  </tbody></table></div>
  <div class="s65-pagination">{{ $records->links('partials.admin-pagination') }}</div>
</section></div>
@endsection

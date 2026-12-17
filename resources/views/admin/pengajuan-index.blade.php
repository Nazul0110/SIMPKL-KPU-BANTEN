@extends('layouts.dashboard')
@section('title','Pengajuan Masuk')
@section('content')
<div class="page-heading"><div><h1>Pengajuan Magang / PKL</h1></div></div>
<div class="filters"><a class="filter-tab {{ !$filter ? 'selected':'' }}" href="{{ route('admin.pengajuan') }}">Semua</a>@foreach(['menunggu'=>'Menunggu','revisi'=>'Perlu Revisi','diterima'=>'Diterima','ditolak'=>'Ditolak'] as $s => $label)<a class="filter-tab {{ $filter===$s ? 'selected':'' }}" href="{{ route('admin.pengajuan',['status'=>$s]) }}">{{ $label }}</a>@endforeach</div>
<section class="panel"><div class="table-wrap"><table data-rl-table><thead><tr><th>Pemohon</th><th>Instansi</th><th>Periode</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
@forelse($list as $p)<tr><td><strong>{{ $p->nama }}</strong><small class="table-secondary">{{ $p->jenis }} • {{ $p->nis_nim }}</small></td><td>{{ $p->instansi_pendidikan }}</td><td>{{ $p->tanggal_mulai->format('d M Y') }}<span class="table-secondary">s.d. {{ $p->tanggal_selesai->format('d M Y') }}</span></td><td><span class="status status-{{ $p->status }}">{{ ucfirst($p->status) }}</span>@if($p->status==='menunggu' && $p->completed_revisions_exists)<small class="table-secondary" style="color:#13795b;font-weight:600">Pengajuan telah direvisi</small>@endif</td><td><a class="btn btn-outline btn-small" href="{{ route('admin.pengajuan.show',$p) }}">Tinjau →</a></td></tr>
@empty<tr><td colspan="5" class="empty-table">Tidak ada pengajuan pada filter ini.</td></tr>@endforelse
</tbody></table></div><div class="panel-pagination">{{ $list->links('partials.admin-pagination') }}</div></section>
@endsection

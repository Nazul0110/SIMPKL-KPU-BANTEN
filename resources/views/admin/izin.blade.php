@extends('layouts.dashboard')
@section('title', 'Pengajuan Izin')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/izin-v24.css') }}?v=2.4.0">
@endpush
@section('content')
<div class="page-heading"><div><h1>Pengajuan Izin</h1></div><span class="izin-v24-count">Menunggu: {{ $menunggu }}</span></div>
<form class="inline-filter" method="get" action="{{ route('admin.izin.index') }}">
  <label for="filter-izin">Status</label>
  <select name="status" id="filter-izin">
    @foreach(['menunggu'=>'Menunggu','disetujui'=>'Disetujui','ditolak'=>'Ditolak','semua'=>'Semua'] as $key => $label)
      <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
    @endforeach
  </select>
  <button type="submit" class="btn btn-red btn-small">Tampilkan</button>
</form>
<section class="panel">
  <div class="table-wrap">
    <table class="izin-v24-table" data-rl-table><thead><tr><th>Peserta</th><th>Tanggal</th><th>Jenis</th><th>Alasan</th><th>Lampiran</th><th>Status / Keputusan</th></tr></thead><tbody>
    @forelse($list as $item)
      <tr>
        <td><strong>{{ $item->user?->name ?? '—' }}</strong><span class="izin-v24-sub">{{ $item->user?->pengajuan?->nis_nim ?? '—' }}</span></td>
        <td>{{ $item->tanggal->format('d/m/Y') }}</td>
        <td>{{ ucfirst($item->jenis) }}</td>
        <td class="izin-v24-alasan">{{ $item->keterangan }}</td>
        <td>@if($item->bukti_path)<a href="{{ route('admin.izin.bukti', $item) }}" class="attendance-photo">Lihat</a>@else — @endif</td>
        <td>
          <span class="izin-v24-status izin-v24-{{ $item->status }}">{{ ucfirst($item->status) }}</span>
          @if($item->status === 'menunggu')
            <form method="post" action="{{ route('admin.izin.decide', $item) }}" class="izin-v24-decision">
              @csrf
              <textarea name="catatan_admin" rows="2" maxlength="500" placeholder="Catatan (wajib jika ditolak)"></textarea>
              <div class="izin-v24-actions">
                <button class="btn btn-red btn-small" type="submit" name="keputusan" value="disetujui" onclick="return confirm('Setujui pengajuan ini?')">Setujui</button>
                <button class="btn btn-outline btn-small" type="submit" name="keputusan" value="ditolak" onclick="return confirm('Tolak pengajuan ini? Pastikan catatan sudah diisi.')">Tolak</button>
              </div>
            </form>
          @elseif($item->catatan_admin)
            <span class="izin-v24-sub">{{ $item->catatan_admin }}</span>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty-table">Tidak ada pengajuan.</td></tr>
    @endforelse
    </tbody></table>
  </div>
  <div class="panel-pagination">{{ $list->links('partials.admin-pagination') }}</div>
</section>
@endsection

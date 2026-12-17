@extends('layouts.dashboard')
@section('title', 'Izin / Sakit')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/izin-v24.css') }}?v=2.4.0">
@endpush
@section('content')
<div class="page-heading"><div><h1>Izin / Sakit</h1></div></div>
<div class="izin-v24-grid">
  <section class="panel">
    <div class="panel-head"><h2>Ajukan Izin</h2></div>
    <form action="{{ route('peserta.izin') }}" method="post" enctype="multipart/form-data" class="izin-v24-form">
      @csrf
      <div class="field"><label for="izin-tanggal">Tanggal</label><input id="izin-tanggal" type="date" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" min="{{ today()->toDateString() }}" max="{{ $maxTanggal }}" required></div>
      <div class="field"><label for="izin-jenis">Jenis</label><select id="izin-jenis" name="jenis" required><option value="izin" @selected(old('jenis') === 'izin')>Izin</option><option value="sakit" @selected(old('jenis') === 'sakit')>Sakit</option></select></div>
      <div class="field"><label for="izin-alasan">Alasan</label><textarea id="izin-alasan" name="keterangan" maxlength="500" minlength="10" rows="4" required>{{ old('keterangan') }}</textarea></div>
      <div class="field"><label for="izin-bukti">Lampiran (opsional)</label><input type="file" id="izin-bukti" name="bukti" accept=".jpg,.jpeg,.png,.pdf"><small>JPG, PNG, atau PDF. Maksimal 3 MB.</small></div>
      <button type="submit" class="btn btn-red btn-full" @disabled(!$pengajuan || $pengajuan->status !== 'diterima' || $maxTanggal < today()->toDateString())>Ajukan</button>
    </form>
  </section>
  <section class="panel">
    <div class="panel-head"><h2>Riwayat Pengajuan</h2></div>
    <div class="table-wrap">
      <table class="izin-v24-table"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Status</th><th>Catatan Admin</th></tr></thead><tbody>
      @forelse($list as $item)
        <tr>
          <td>{{ $item->tanggal->format('d/m/Y') }}</td>
          <td>{{ ucfirst($item->jenis) }}</td>
          <td><span class="izin-v24-status izin-v24-{{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
          <td>{{ $item->catatan_admin ?: '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="4" class="empty-table">Belum ada pengajuan.</td></tr>
      @endforelse
      </tbody></table>
    </div>
    <div class="panel-pagination">{{ $list->links('partials.pagination') }}</div>
  </section>
</div>
@endsection

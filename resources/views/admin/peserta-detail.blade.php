@extends('layouts.dashboard')
@section('title','Detail Peserta')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-peserta-v6520.css') }}">
<link rel="stylesheet" href="{{ asset('css/simpkl-identitas-v721.css') }}?v=7.2.2">
@endpush
@section('content')
<div class="p20-page p22-detail">
  <a class="p20-back" href="{{ route('admin.peserta',$listFilters) }}">&larr; Data Peserta</a>
  <div class="page-heading"><div><h1>Detail Peserta</h1></div></div>
  <section class="panel p20-profile">
    <div class="p20-profile-head">
      <img class="p20-avatar" src="{{ $peserta->profile_photo_path ? route('profil.foto',$peserta) : asset('images/avatar-user-v43.svg') }}" alt="">
      <div class="p20-identity"><h2>{{ $peserta->name }}</h2><p>{{ $p->instansi_pendidikan ?? '—' }} @if($p->jurusan) · {{ $p->jurusan }} @endif</p><span>{{ $p->jenis }} · {{ $p->nis_nim }}</span></div>
      <span class="p20-pill {{ $period==='Berlangsung' ? 'p20-green' : '' }}">{{ $period }}</span>
    </div>
    <div class="p20-profile-info">
      <div><span>Tanggal Mulai</span><strong>{{ $p->tanggal_mulai?->translatedFormat('d F Y') ?? '—' }}</strong></div>
      <div><span>Tanggal Selesai</span><strong>{{ $p->tanggal_selesai?->translatedFormat('d F Y') ?? '—' }}</strong></div>
      @if($p->mulai_digital)<div><span>Mulai Pencatatan Digital</span><strong>{{ $p->mulaiPencatatan()->format('d/m/Y') }}</strong></div>@endif
      <div class="p22-account"><span>Status Akun</span><strong>{{ $peserta->is_active ? 'Aktif' : ($peserta->manual_deactivated_at ? 'Nonaktif' : 'Belum Aktivasi') }}</strong></div>
    </div>
    <div class="p20-profile-actions">
      <a class="btn btn-outline btn-small" href="{{ route('admin.pengajuan.show',$p) }}">{{ !$peserta->is_active && !$peserta->activated_at && !$peserta->manual_deactivated_at ? 'Kelola Aktivasi Akun' : 'Detail Pengajuan' }}</a>
      @if($p->tanggal_mulai && $p->tanggal_selesai && $p->tanggal_mulai->lte($p->tanggal_selesai))
      <a class="btn btn-outline btn-small" href="{{ route('admin.laporan.detail',$peserta) }}">Laporan Kehadiran</a>
      @endif
    </div>
  </section>
  <nav class="p20-tabs" aria-label="Detail peserta">
    @foreach(['ringkasan'=>'Ringkasan','identitas'=>'Identitas & Kontak','absensi'=>'Absensi','laporan'=>'Laporan Kegiatan','izin'=>'Izin & Sakit','sertifikat'=>'Sertifikat'] as $key=>$label)
      <a href="{{ route('admin.peserta.detail',['peserta'=>$peserta,'tab'=>$key]) }}" @if($tab===$key) aria-current="page" @endif aria-label="{{ $label }}"><span class="p22-tab-full">{{ $label }}</span><span class="p22-tab-short" aria-hidden="true">{{ ['identitas'=>'Identitas & Kontak','laporan'=>'Laporan'][ $key ] ?? $label }}</span></a>
    @endforeach
  </nav>
  @if(in_array($tab,['ringkasan','absensi','laporan'],true) && !($rekap['tersedia'] ?? false))
    <section class="panel p20-empty">Periode kegiatan belum tersedia.</section>
  @elseif($tab==='ringkasan')
    @php($j=$rekap['jumlah'])
    <div class="p20-stats p20-summary">
      @foreach(['Kehadiran'=>$j['hari_dinilai'] ? number_format($j['persen_hadir'],1,',','.').'%' : '—','Hadir'=>$j['hadir'].' hari','Terlambat'=>$j['terlambat'].' kali','Izin'=>$j['izin'].' hari','Sakit'=>$j['sakit'].' hari','Alpa'=>$j['alpa'].' hari'] as $label=>$value)
        <div class="panel p20-stat"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
      @endforeach
    </div>
    @if($jadwalHariIni)
    <section class="panel p20-section"><div class="panel-head"><h2>Jadwal Hari Ini</h2></div>
      @foreach(['Jenis jadwal'=>\App\Services\AttendanceMonitoringProjection::label($jadwalHariIni['sumber']),'Jam masuk'=>$jadwalHariIni['masuk'],'Batas masuk'=>$jadwalHariIni['batas'],'Jam pulang normal'=>$jadwalHariIni['pulang']] as $label=>$value)
        <div class="p20-line"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
      @endforeach
    </section>
    @endif
    <section class="panel p20-section"><div class="panel-head"><h2>Kedisiplinan Peserta</h2></div>
      @foreach(['Hari kerja dinilai'=>$j['hari_dinilai'].' hari','Total keterlambatan'=>$totalTelat.' menit','Lupa absen masuk'=>$j['lupa_absen_masuk'].' kali','Lupa absen pulang'=>$j['belum_lengkap'].' hari','Laporan kegiatan'=>$totalLaporan.' laporan'] as $label=>$value)
        <div class="p20-line"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
      @endforeach
    </section>
  @elseif($tab==='identitas')
    @include('admin.partials.peserta-identitas')
  @elseif($tab==='absensi')
    <section class="panel p20-section"><div class="panel-head"><h2>Riwayat Absensi</h2><a class="btn btn-outline btn-small" href="{{ route('admin.laporan.peserta.export',['peserta'=>$peserta,'format'=>'xlsx']) }}">Unduh Excel</a></div>
      <div class="table-wrap p20-scroll"><table class="p20-table" data-rl-table><thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Target Pulang</th><th>Terlambat</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>
      @forelse($rows as $r)
        <tr><td>{{ $r['tanggal']->format('d/m/Y') }}@if($r['sumber_jadwal'])<div class="p20-muted" style="font-size:11px">{{ $r['sumber_jadwal'] }}</div>@endif</td><td>{{ $r['masuk'] ?? '—' }}</td><td>{{ $r['pulang'] ?? '—' }}</td><td>{{ $r['pulang_wajib'] ?? '—' }}</td><td>{{ $r['terlambat'] }} menit</td><td><span class="p20-pill {{ $r['key']==='hadir' ? ($r['terlambat']>0 ? 'p20-amber' : 'p20-green') : ($r['key']==='alpa' ? 'p20-red' : '') }}">{{ $r['status'] }}</span></td><td>{{ $r['keterangan'] ?: '—' }}</td></tr>
      @empty <tr><td colspan="7" class="p20-empty">Belum ada riwayat absensi.</td></tr> @endforelse
      </tbody></table></div><div class="panel-pagination">{{ $rows->links('partials.admin-pagination') }}</div>
    </section>
  @elseif($tab==='laporan')
    <section class="panel p20-section"><div class="panel-head"><h2>Laporan Kegiatan</h2><a class="btn btn-outline btn-small" href="{{ route('admin.laporan.detail',$peserta) }}">Laporan Lengkap</a></div>
      @forelse($rows as $r)
        <div class="p20-log"><strong>{{ $r['tanggal']->locale('id')->translatedFormat('l, d F Y') }}</strong><p class="da21-sub">{{ $r['report_status'] }}</p><p>{{ $r['laporan_kegiatan'] ?: '—' }}</p>@if($r['foto_kegiatan'])<a href="{{ route('admin.laporan.detail',$peserta) }}">Lihat lampiran di laporan lengkap</a>@endif</div>
      @empty <div class="p20-empty">Belum ada laporan kegiatan.</div> @endforelse
      <div class="panel-pagination">{{ $rows->links('partials.admin-pagination') }}</div>
    </section>
  @elseif($tab==='izin')
    <section class="panel p20-section"><div class="panel-head"><h2>Riwayat Izin & Sakit</h2><a class="btn btn-outline btn-small" href="{{ route('admin.izin.index',['status'=>'semua']) }}">Pengajuan Izin</a></div>
      <div class="table-wrap p20-scroll"><table class="p20-table" data-rl-table><thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Status</th><th>Catatan Admin</th><th>Bukti</th></tr></thead><tbody>
      @forelse($rows as $r)
        <tr><td>{{ $r->tanggal?->format('d/m/Y') }}</td><td>{{ ucfirst($r->jenis) }}</td><td>{{ $r->keterangan ?: '—' }}</td><td><span class="p20-pill {{ $r->status==='disetujui' ? 'p20-green' : ($r->status==='ditolak' ? 'p20-red' : 'p20-amber') }}">{{ ucfirst($r->status) }}</span></td><td>{{ $r->catatan_admin ?: '—' }}</td><td>@if($r->bukti_path)<a href="{{ route('admin.izin.bukti',$r) }}">Lihat Bukti</a>@else — @endif</td></tr>
      @empty <tr><td colspan="6" class="p20-empty">Belum ada pengajuan izin atau sakit.</td></tr> @endforelse
      </tbody></table></div><div class="panel-pagination">{{ $rows->links('partials.admin-pagination') }}</div>
    </section>
  @elseif($tab==='sertifikat')
    <section class="panel p20-section"><div class="panel-head"><h2>Sertifikat</h2></div>
      @forelse($rows as $r)
        <div class="p20-cert"><div><strong>{{ $r->nomor_surat ?: 'Sertifikat '.$p->jenis }}</strong><p>{{ $r->tanggal_terbit?->format('d/m/Y') ?? $r->requested_at?->format('d/m/Y') ?? '—' }}</p></div><span class="p20-pill {{ $r->status==='diterbitkan' ? 'p20-green' : 'p20-amber' }}">{{ ucfirst($r->status) }}</span><a class="btn btn-outline btn-small" href="{{ route('admin.sertifikat.show',$r) }}">Detail</a></div>
      @empty <div class="p20-empty">Belum ada pengajuan sertifikat.</div> @endforelse
      <div class="panel-pagination">{{ $rows->links('partials.admin-pagination') }}</div>
    </section>
  @endif
</div>
@endsection

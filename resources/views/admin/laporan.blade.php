@extends('layouts.dashboard')
@section('title', 'Laporan Kehadiran')
@section('content')
<link rel="stylesheet" href="{{ asset('css/simpkl-laporan-v6522.css') }}?v=6.5.22">
<link rel="stylesheet" href="{{ asset('css/laporan-v6904.css') }}?v=6.9.0.5.4">
<link rel="stylesheet" href="{{ asset('css/admin-report-v78.css') }}?v=7.8.1">
<div class="rp22 rp6904 ar78">
    <div class="page-heading"><div><h1>Laporan Kehadiran</h1></div></div>
    <div class="rp22-cards">
        @foreach([['Total Peserta',$summary['total']],['Magang',$summary['magang']],['PKL',$summary['pkl']],['Tingkat Kehadiran',$summary['persen'] === null ? '—' : number_format($summary['persen'],1,',','.').'%']] as $metric)
            <div class="rp22-panel rp22-card"><span>{{ $metric[0] }}</span><strong>{{ $metric[1] }}</strong>@if($metric[0]==='Tingkat Kehadiran')<small>{{ $summary['hadir'] }} hadir / {{ $summary['dinilai'] }} hari dinilai</small>@endif</div>
        @endforeach
    </div>
    <section class="rp22-panel ar78-workspace" aria-labelledby="rp6904-results-title">
        <header class="ar78-head"><h2 id="rp6904-results-title">Rekap Peserta</h2><div class="rp22-actions"><a class="rp22-btn" href="{{ route('admin.laporan.export',array_merge($filters,['format'=>'xlsx'])) }}">Excel</a><a class="rp22-btn rp22-primary" href="{{ route('admin.laporan.export',array_merge($filters,['format'=>'print'])) }}" target="_blank" rel="noopener">Cetak / PDF</a></div></header>
        <form method="get" action="{{ route('admin.laporan') }}" class="rp22-filter ar78-filter">
            <label>Jenis Kegiatan<select name="jenis"><option value="semua" @selected($jenis==='semua')>Semua Kegiatan</option><option value="Magang" @selected($jenis==='Magang')>Magang</option><option value="PKL" @selected($jenis==='PKL')>PKL</option></select></label>
            <label>Status Periode<select name="periode"><option value="semua" @selected($periode==='semua')>Semua Status</option><option value="aktif" @selected($periode==='aktif')>Berlangsung</option><option value="selesai" @selected($periode==='selesai')>Selesai</option><option value="belum_mulai" @selected($periode==='belum_mulai')>Belum Mulai</option></select></label>
            <label>Cari Peserta<input name="cari" value="{{ $cari }}" placeholder="Nama atau NIM/NISN" maxlength="100"></label>
            <div class="rp22-actions"><button class="rp22-btn rp22-primary" type="submit">Terapkan</button>@if($jenis!=='semua'||$periode!=='semua'||$cari!=='')<a class="rp22-btn" href="{{ route('admin.laporan') }}">Reset</a>@endif</div>
        </form>
        <div class="rp22-scroll" role="region" aria-label="Tabel rekap kehadiran peserta" tabindex="0"><table class="rp22-table ar78-list-table" data-rl-table>
            <thead><tr><th>Peserta</th><th>Periode</th><th>Hari Kerja</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpa</th><th>Terlambat</th><th title="Jumlah hadir dibagi hari dinilai. Terlambat termasuk hadir.">Kehadiran</th><th>Tindakan</th></tr></thead>
            <tbody>
            @forelse($rows as $entry)
                @php($u=$entry['user'])
                @php($r=$entry['rekap'])
                <tr><td><strong class="ar78-person">{{ $u->name }}</strong><small>{{ $u->pengajuan?->jenis }} · {{ $u->pengajuan?->nis_nim }}</small></td>
                @if($r['tersedia'])
                    <td>{{ $r['mulai']->format('d/m/Y') }}<small>s.d. {{ $r['selesai']->format('d/m/Y') }}</small>@if($r['mulai_digital']->gt($r['mulai']))<small>Digital: {{ $r['mulai_digital']->format('d/m/Y') }}</small>@endif</td>
                    <td><strong>{{ $r['jumlah']['hari_kerja'] }}</strong><small>{{ $r['jumlah']['hari_dinilai'] }} dinilai</small></td>
                    @foreach(['hadir','izin','sakit','alpa','terlambat'] as $key)<td>{{ $r['jumlah'][$key] }}</td>@endforeach
                    <td>@if($r['jumlah']['hari_dinilai']>0)<strong>{{ number_format($r['jumlah']['persen_hadir'],1,',','.') }}%</strong>@else<span>—</span>@endif</td>
                    <td><a class="rp22-btn ar78-detail-link" href="{{ route('admin.laporan.detail',array_merge($filters,['peserta'=>$u,'page'=>$list->currentPage(),'per_halaman'=>\App\Services\ResponsiveList::mobile(request())?'5':'desktop'])) }}">Detail</a></td>
                @else<td colspan="9"><span class="rp6904-unavailable">Periode tidak tersedia</span></td>@endif
                </tr>
            @empty<tr><td colspan="10" class="rp22-empty"><strong>Tidak ada peserta yang sesuai.</strong></td></tr>@endforelse
            </tbody>
        </table></div>

        <footer class="rp22-footer">@unless($list->hasPages())<span>{{ $list->firstItem() ?? 0 }}–{{ $list->lastItem() ?? 0 }} dari {{ $list->total() }} peserta</span>@endunless{{ $list->links('partials.admin-pagination') }}</footer>
    </section>
</div>
@endsection

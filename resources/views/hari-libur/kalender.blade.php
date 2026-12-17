@extends('layouts.dashboard')
@section('title', 'Kalender Kerja')
@section('content')
<div class="hc-page wc-page">
    <div class="page-heading hc-heading"><h1>Kalender Kerja</h1></div>
    <div class="hc-stat-row wc-stats">
        <div class="hc-stat"><span>Hari Kerja</span><strong>{{ $jumlahHariKerja }}</strong></div>
        <div class="hc-stat"><span>Libur Nasional</span><strong>{{ $jumlahNasional }}</strong></div>
        <div class="hc-stat"><span>Libur KPU</span><strong>{{ $jumlahKantor }}</strong></div>
        <div class="hc-stat"><span>Kerja Khusus</span><strong>{{ $specials->count() }}</strong></div>
    </div>
    <div class="hc-main-grid {{ $isAdmin ? '' : 'hc-main-grid--single' }}">
        <section class="hc-panel hc-calendar-panel" id="kalender-hari-libur" aria-label="Kalender kerja">
            <div class="hc-calendar-top">
                <h2>{{ $bulanLabel }}</h2>
                <div class="hc-month-nav">
                    <a href="{{ route($calendarRoute, ['bulan'=>$bulanSebelumnya,'tab'=>$tab]) }}" aria-label="Bulan sebelumnya">‹</a>
                    <a href="{{ route($calendarRoute, ['bulan'=>now('Asia/Jakarta')->format('Y-m'),'tab'=>$tab]) }}" class="hc-today">Bulan Ini</a>
                    <a href="{{ route($calendarRoute, ['bulan'=>$bulanBerikutnya,'tab'=>$tab]) }}" aria-label="Bulan berikutnya">›</a>
                </div>
            </div>
            <div class="hc-legend">
                <span><i class="hc-dot hc-dot-working"></i>Hari kerja</span>
                <span><i class="hc-dot wc-dot-special"></i>Kerja khusus</span>
                <span><i class="hc-dot hc-dot-national"></i>Libur nasional</span>
                <span><i class="hc-dot hc-dot-office"></i>Libur KPU</span>
                <span><i class="hc-dot hc-dot-weekend"></i>Akhir pekan</span>
            </div>
            <div class="hc-calendar-wrap">
                <table class="hc-calendar">
                    <thead><tr><th scope="col">Sen</th><th scope="col">Sel</th><th scope="col">Rab</th><th scope="col">Kam</th><th scope="col">Jum</th><th scope="col">Sab</th><th scope="col">Min</th></tr></thead>
                    <tbody>
                    @foreach($minggu as $pekan)
                        <tr>
                        @foreach($pekan as $hari)
                            @php($cellClass = match($hari['state']) {'special'=>'wc-special','kerja'=>'hc-working','nasional'=>'hc-holiday-nasional','kantor'=>'hc-holiday-kantor',default=>'hc-weekend'})
                            <td class="hc-cell {{ !$hari['di_bulan'] ? 'hc-other' : $cellClass }} {{ $hari['dipilih'] ? 'hc-selected' : '' }}">
                                @if($hari['di_bulan'])
                                <a class="hc-day" href="{{ route($calendarRoute,['bulan'=>$bulan,'tanggal'=>$hari['tanggal'],'tab'=>$tab]) }}#kalender-hari-libur" aria-label="{{ \Carbon\Carbon::parse($hari['tanggal'])->locale('id')->translatedFormat('l, d F Y') }} — {{ $hari['special']?->nama ?? $hari['libur']?->nama ?? ($hari['state']==='kerja' ? 'Hari kerja' : 'Akhir pekan') }}" @if($hari['hari_ini']) aria-current="date" @endif>
                                    <span class="hc-day-number">{{ $hari['nomor'] }}</span>
                                    @if($hari['special'] || $hari['libur'])
                                        <span class="hc-day-caption">{{ $hari['special']?->nama ?? $hari['libur']->nama }}</span>
                                        <span class="hc-day-dot" aria-hidden="true"></span>
                                    @endif
                                </a>
                                @endif
                            </td>
                        @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="hc-selection">
                <div>
                    <strong>{{ \Carbon\Carbon::parse($dipilih)->locale('id')->translatedFormat('l, d F Y') }}</strong>
                    @if($specialPilihan)
                        <span class="wc-special-text">{{ $specialPilihan->nama }} · {{ $specialPilihan->jam_masuk }}–{{ $specialPilihan->jam_pulang }} WIB</span>
                    @elseif($pilihan)
                        <span>{{ $pilihan->nama }}</span>
                    @else
                        <span>{{ \Carbon\Carbon::parse($dipilih)->isWeekend() ? 'Akhir pekan' : 'Hari kerja' }}</span>
                    @endif
                </div>
                @if($specialPilihan)<span class="wc-tag">Kerja Khusus</span>
                @elseif($pilihan)<span class="hc-source">{{ $pilihan->sumber === 'nasional' ? 'Nasional' : 'KPU' }}</span>@endif
            </div>
        </section>
        @if($isAdmin)
        <aside class="hc-panel hc-side-panel">
            <nav class="wc-tabs" aria-label="Jenis pengaturan kalender">
                <a href="{{ route($calendarRoute,['bulan'=>$bulan,'tanggal'=>$dipilih,'tab'=>'libur']) }}" class="{{ $tab==='libur' ? 'active' : '' }}" @if($tab==='libur') aria-current="page" @endif>Hari Libur</a>
                <a href="{{ route($calendarRoute,['bulan'=>$bulan,'tanggal'=>$dipilih,'tab'=>'khusus']) }}" class="{{ $tab==='khusus' ? 'active' : '' }}" @if($tab==='khusus') aria-current="page" @endif>Kerja Khusus</a>
            </nav>
            <h2>{{ ($edit ? 'Ubah ' : 'Tambah ').($tab==='khusus' ? 'Hari Kerja Khusus' : 'Hari Libur') }}</h2>
            <form method="post" action="{{ $tab==='khusus' ? ($edit ? route('admin.hari-libur.special.update',$edit->id) : route('admin.hari-libur.special.store')) : ($edit ? route('admin.hari-libur.update',$edit->id) : route('admin.hari-libur.store')) }}" class="hc-form">
                @csrf
                @if($edit) @method('PUT') @endif
                <label for="wc-tanggal">Tanggal</label>
                <input id="wc-tanggal" type="date" name="tanggal" min="{{ $tomorrow }}" value="{{ old('tanggal',$edit?->tanggal ?? ($dipilih >= $tomorrow ? $dipilih : '')) }}" required>
                @error('tanggal')<small class="hc-error">{{ $message }}</small>@enderror
                <label for="wc-nama">{{ $tab==='khusus' ? 'Nama Kegiatan' : 'Nama Hari Libur' }}</label>
                <input id="wc-nama" name="nama" type="text" maxlength="120" value="{{ old('nama',$edit?->nama ?? '') }}" required>
                @error('nama')<small class="hc-error">{{ $message }}</small>@enderror
                @if($tab==='khusus')
                    <label for="wc-buka">Jam Pembukaan Absen (WIB)</label>
                    <input type="time" id="wc-buka" name="jam_buka" value="{{ old('jam_buka',$edit ? ($edit->jam_buka ?? '00:00') : $global['buka']) }}" required>
                    @error('jam_buka')<small class="hc-error">{{ $message }}</small>@enderror
                    <div class="wc-time-grid">
                        <div><label for="wc-masuk">Jam Masuk</label><input type="time" id="wc-masuk" name="jam_masuk" value="{{ old('jam_masuk',$edit?->jam_masuk ?? $global['masuk']) }}" required>@error('jam_masuk')<small class="hc-error">{{ $message }}</small>@enderror</div>
                        <div><label for="wc-pulang">Jam Pulang</label><input type="time" id="wc-pulang" name="jam_pulang" value="{{ old('jam_pulang',$edit?->jam_pulang ?? $global['pulang']) }}" required>@error('jam_pulang')<small class="hc-error">{{ $message }}</small>@enderror</div>
                    </div>
                    <label for="wc-toleransi">Toleransi Masuk (menit)</label>
                    <input type="number" id="wc-toleransi" name="toleransi_menit" min="0" max="240" value="{{ old('toleransi_menit',$edit?->toleransi_menit ?? $global['toleransi']) }}" required>
                    @error('toleransi_menit')<small class="hc-error">{{ $message }}</small>@enderror
                    <small class="wc-help">Berlaku untuk seluruh peserta pada hari libur.</small>
                @endif
                <button class="btn btn-red hc-submit" type="submit">{{ $edit ? 'Simpan Perubahan' : 'Simpan' }}</button>
                @if($edit)<a class="hc-cancel" href="{{ route($calendarRoute,['bulan'=>$bulan,'tanggal'=>$dipilih,'tab'=>$tab]) }}">Batal</a>@endif
            </form>
        </aside>
        @endif
    </div>
    <section class="hc-panel hc-event-panel">
        <div class="hc-event-title"><h2>Agenda Kalender</h2></div>
        @forelse($specials->map(fn($r)=>['data'=>$r,'special'=>true])->concat($items->map(fn($r)=>['data'=>$r,'special'=>false]))->sortBy(fn($r)=>$r['data']->tanggal) as $entry)
            @php($item = $entry['data'])
            @php($isSpecial = $entry['special'])
            <div class="hc-event">
                <div class="hc-event-date"><strong>{{ \Carbon\Carbon::parse($item->tanggal)->format('d') }}</strong><small>{{ \Carbon\Carbon::parse($item->tanggal)->locale('id')->translatedFormat('M') }}</small></div>
                <div class="hc-event-info">
                    <strong>{{ $item->nama }}</strong>
                    <span>{{ $isSpecial ? 'Kerja Khusus · '.$item->jam_masuk.'–'.$item->jam_pulang.' WIB' : ($item->sumber==='nasional' ? 'Libur Nasional' : 'Libur KPU') }}@if(!$isSpecial && $specialByDate->has($item->tanggal)) · Kerja khusus berlaku @endif</span>
                </div>
                @if($isAdmin && $item->tanggal > $today && ($isSpecial || ($item->sumber==='kantor' && !$specialByDate->has($item->tanggal))))
                    <div class="hc-event-actions">
                        <a class="hc-edit" href="{{ route($calendarRoute,['bulan'=>$bulan,'tanggal'=>$item->tanggal,'tab'=>$isSpecial ? 'khusus' : 'libur','edit'=>$item->id]) }}">Ubah</a>
                        <form method="post" action="{{ $isSpecial ? route('admin.hari-libur.special.destroy',$item->id) : route('admin.hari-libur.destroy',$item->id) }}" onsubmit="return confirm('{{ $isSpecial ? 'Batalkan hari kerja khusus ini?' : 'Hapus hari libur ini?' }}')">
                            @csrf @method('DELETE')
                            <button class="hc-delete" type="submit">{{ $isSpecial ? 'Batalkan' : 'Hapus' }}</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="hc-empty">Tidak ada agenda khusus pada bulan ini.</div>
        @endforelse
    </section>
</div>
@endsection

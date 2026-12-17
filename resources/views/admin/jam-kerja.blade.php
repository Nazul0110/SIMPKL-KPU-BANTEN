@extends('layouts.dashboard')
@section('title', 'Pengaturan Waktu Absensi')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-attendance-schedule.css') }}?v=8220">
<script src="{{ asset('js/simpkl-schedule-workspace.js') }}?v=8220" defer></script>
@endpush
@section('content')
<div class="page-heading"><div><h1>Pengaturan Waktu Absensi</h1></div></div>
<div class="sc-workspace">
  <nav class="sc-tabs" aria-label="Jenis jadwal">
    @foreach(['global'=>'Jadwal Global','hari'=>'Hari Khusus','individu'=>'Jadwal Individu','laporan'=>'Laporan Kegiatan'] as $key=>$label)
      <a href="{{ route('admin.jam-kerja', ['tab'=>$key]) }}" class="{{ $tab===$key?'is-active':'' }}" @if($tab===$key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
  </nav>
  @if($tab==='laporan')
    <section class="panel sc-panel sc-report-settings">
      <header class="sc-report-header">
        <h2>Laporan Kegiatan</h2>
        <a class="sc-history" href="{{ route('admin.aktivitas',['tab'=>'pengaturan','q'=>'pembukaan laporan']) }}">Riwayat Perubahan</a>
      </header>
      <form method="post" action="{{ route('admin.jam-kerja.laporan') }}" class="sc-report-form">
        @csrf
        <div class="sc-report-input">
          <label for="jam_laporan">Jam pembukaan (WIB)</label>
          <input type="time" id="jam_laporan" name="jam_laporan" required value="{{ old('jam_laporan',$reportOpening) }}" @error('jam_laporan') aria-invalid="true" aria-describedby="sc-report-error" @enderror>
          @error('jam_laporan')<small id="sc-report-error" class="sc-error" role="alert">{{ $message }}</small>@enderror
        </div>
        <div class="sc-actions sc-span sc-report-actions"><small class="sc-effective">Berlaku setelah disimpan</small><button class="btn btn-red sc-report-save" type="submit">Simpan Pengaturan</button></div>
      </form>
    </section>
  @else
  @if($tab==='hari')
    <nav class="sc-days" aria-label="Pilih hari">
      @foreach($days as $day=>$label)
        <a href="{{ route('admin.jam-kerja', ['tab'=>'hari','hari'=>$day]) }}" class="{{ $hari===$day?'is-active':'' }}" @if($hari===$day) aria-current="page" @endif><span>{{ $label }}</span><small class="sc-day-source {{ $dayStates[$day]['special']?'is-special':'' }}">{{ $dayStates[$day]['special']?'Khusus':'Global' }}</small></a>
      @endforeach
    </nav>
  @elseif($tab==='individu' && $selected)
    <a class="sc-back" href="{{ route('admin.jam-kerja',['tab'=>'individu']) }}">← Daftar Jadwal Individu</a>
  @endif
  @if($tab==='individu' && !$selected)
    <section class="panel sc-panel sc-overview">
      <div class="sc-heading"><div><h2>Jadwal Individu</h2></div><a class="sc-history" href="{{ route('admin.aktivitas',['tab'=>'pengaturan','q'=>'jadwal']) }}">Riwayat Perubahan</a></div>
      <details class="sc-add" @if($individualRules->isEmpty() && !$participants->isEmpty()) open @endif>
        <summary>Atur Jadwal Peserta</summary>
        <form class="sc-picker" method="get" action="{{ route('admin.jam-kerja') }}">
          <input type="hidden" name="tab" value="individu">
          <div class="field"><label for="sc-peserta">Peserta</label><select id="sc-peserta" name="peserta" required>
            <option value="">Pilih peserta</option>
            @foreach($participants as $person)
              <option value="{{ $person->id }}">{{ $person->name }} · {{ $person->pengajuan?->nis_nim }} · {{ $person->pengajuan?->jenis }}</option>
            @endforeach
          </select></div>
          <button type="submit" class="btn btn-red" @disabled($participants->isEmpty())>Atur Jadwal</button>
        </form>
      </details>
      <div class="sc-list" role="table" aria-label="Daftar jadwal individu">
        <div class="sc-list-head" role="row"><span role="columnheader">Peserta</span><span role="columnheader">Periode jadwal</span><span role="columnheader">Jam kerja</span><span role="columnheader">Status</span><span role="columnheader">Tindakan</span></div>
        @forelse($individualRules as $rule)
          @php $person=$participantNames->get($rule->user_id); $status=$rule->mulai > $today->addDay()->toDateString() ? 'terjadwal' : 'berlaku'; @endphp
          <div class="sc-list-row" role="row">
            <div class="sc-list-person" role="cell"><strong>{{ $person?->name ?? 'Peserta' }}</strong><small>{{ $person?->pengajuan?->jenis }} · {{ $person?->pengajuan?->nis_nim }}</small></div>
            <div role="cell"><span class="sc-mobile-label">Periode jadwal</span>{{ \Carbon\CarbonImmutable::parse($rule->mulai)->format('d/m/Y') }} – {{ $rule->selesai ? \Carbon\CarbonImmutable::parse($rule->selesai)->format('d/m/Y') : 'Akhir kegiatan' }}</div>
            <div role="cell"><span class="sc-mobile-label">Jam kerja</span><strong>{{ $rule->jam_masuk }} – {{ $rule->jam_pulang }}</strong><small>Buka {{ $rule->jam_buka ?? '00:00' }} · Toleransi {{ $rule->toleransi_menit }} menit</small></div>
            <div role="cell"><span class="sc-status sc-status-{{ $status }}">{{ $status==='terjadwal' ? 'Terjadwal' : ($rule->mulai > $today->toDateString() ? 'Mulai berikutnya' : 'Berlaku') }}</span></div>
            <div class="sc-list-action" role="cell"><a class="btn btn-outline" href="{{ route('admin.jam-kerja',['tab'=>'individu','peserta'=>$rule->user_id]) }}">Kelola</a></div>
          </div>
        @empty
          <p class="sc-empty-text">{{ $participants->isEmpty()?'Tidak ada peserta yang tersedia.':'Belum ada jadwal individu.' }}</p>
        @endforelse
      </div>
      @if($individualRules->hasPages())
        <div class="sc-pagination"><span>{{ $individualRules->firstItem() }}–{{ $individualRules->lastItem() }} dari {{ $individualRules->total() }}</span><nav aria-label="Halaman jadwal">@if($individualRules->previousPageUrl())<a class="btn btn-outline" href="{{ $individualRules->previousPageUrl() }}">‹</a>@endif<span>{{ $individualRules->currentPage() }} / {{ $individualRules->lastPage() }}</span>@if($individualRules->nextPageUrl())<a class="btn btn-outline" href="{{ $individualRules->nextPageUrl() }}">›</a>@endif</nav></div>
      @endif
    </section>
  @else
    <section class="panel sc-panel">
      <div class="sc-heading">
        <div><h2>{{ $tab==='global' ? 'Jadwal Global' : ($tab==='hari' ? 'Jadwal Hari '.$days[$hari] : $selected->name) }}</h2>
        @if($tab==='individu')<p>{{ $selected->pengajuan->jenis.' · '.$selected->pengajuan->nis_nim.' · '.$selected->pengajuan->tanggal_mulai->format('d/m/Y').' – '.$selected->pengajuan->tanggal_selesai->format('d/m/Y') }}</p>@endif</div>
        <a class="sc-history" href="{{ route('admin.aktivitas', ['tab'=>'pengaturan','q'=>'jadwal']) }}">Riwayat Perubahan</a>
      </div>
      <div class="sc-current">
        <div class="sc-current-title"><strong>{{ $tab==='hari' ? 'Jadwal '.$days[$hari].' berikutnya' : 'Jadwal berikutnya' }}</strong><span>{{ $preview->format('d/m/Y') }} · {{ \App\Services\AttendanceScheduleRules::label($effective['sumber']) }}</span></div>
        <dl class="sc-metrics">
          <div><dt>Pembukaan absen</dt><dd>{{ $effective['buka'] }}</dd></div>
          <div><dt>Jam masuk</dt><dd>{{ $effective['masuk'] }}</dd></div>
          <div><dt>Batas masuk</dt><dd>{{ \Carbon\CarbonImmutable::parse($effective['masuk'])->addMinutes($effective['toleransi'])->format('H:i') }}</dd></div>
          <div><dt>Jadwal pulang</dt><dd>{{ $effective['pulang'] }}</dd></div>
          <div><dt>Toleransi</dt><dd>{{ $effective['toleransi'] }} <small>menit</small></dd></div>
        </dl>
      </div>
      <form method="post" action="{{ route('admin.jam-kerja.umum') }}" class="sc-form">
        @csrf
        <input type="hidden" name="cakupan" value="{{ $tab }}"><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="hari" value="{{ $hari }}"><input type="hidden" name="user_id" value="{{ $uid ?: '' }}"><input type="hidden" name="revision" value="{{ $revision }}">
        <h3>Pengaturan Jadwal</h3>
        @if($tab!=='global')
          <div class="field sc-span"><label for="sc-mode">{{ $tab==='hari' ? 'Ketentuan hari '.$days[$hari] : 'Ketentuan jadwal peserta' }}</label><select name="aktif" id="sc-mode" required><option value="0" @selected((string)(int)old('aktif',$current?->aktif ?? 0)==='0')>{{ $tab==='hari'?'Ikuti jadwal global':'Ikuti jadwal umum / hari khusus' }}</option><option value="1" @selected((string)(int)old('aktif',$current?->aktif ?? 0)==='1')>Gunakan jadwal khusus</option></select></div>
        @endif
        <div class="field sc-custom-time"><label for="sc-open">Jam pembukaan absen (WIB)</label><input id="sc-open" type="time" name="jam_buka" value="{{ old('jam_buka',$defaults['buka']) }}" required>@error('jam_buka')<small class="sc-error">{{ $message }}</small>@enderror<small>Peserta dapat absen mulai jam ini.</small></div>
        <div class="field sc-custom-time"><label for="sc-in">Jam masuk</label><input id="sc-in" type="time" name="jam_masuk" value="{{ old('jam_masuk',$defaults['masuk']) }}" required>@error('jam_masuk')<small class="sc-error">{{ $message }}</small>@enderror</div>
        <div class="field sc-custom-time"><label for="sc-out">Jadwal pulang</label><input id="sc-out" type="time" name="jam_pulang" value="{{ old('jam_pulang',$defaults['pulang']) }}" required>@error('jam_pulang')<small class="sc-error">{{ $message }}</small>@enderror</div>
        <div class="field sc-custom-time"><label for="sc-limit">Toleransi masuk (menit)</label><input id="sc-limit" type="number" name="toleransi_menit" min="0" max="240" value="{{ old('toleransi_menit',$defaults['toleransi']) }}" required>@error('toleransi_menit')<small class="sc-error">{{ $message }}</small>@enderror</div>
        <div class="sc-date-note sc-custom-time">Batas masuk: <strong id="sc-preview-limit">{{ \Carbon\CarbonImmutable::parse($defaults['masuk'])->addMinutes($defaults['toleransi'])->format('H:i') }}</strong></div>
        @error('revision')<p class="sc-error sc-span">{{ $message }}</p>@enderror
        @error('user_id')<p class="sc-error sc-span">{{ $message }}</p>@enderror
        @if($upcoming->contains(fn ($rule) => $rule->mulai > $startDefault))
          <p class="sc-replace sc-span">Jadwal mendatang pada cakupan ini akan diganti saat disimpan.</p>
        @endif
        <div class="sc-actions sc-span"><small class="sc-effective">@if($tab==='hari') Setiap {{ $days[$hari] }} · Mulai {{ $dayPreview->format('d/m/Y') }} @elseif($tab==='individu') Berlaku {{ \Carbon\CarbonImmutable::parse($startDefault)->format('d/m/Y') }} – {{ \Carbon\CarbonImmutable::parse($periodEnd)->format('d/m/Y') }} @else Berlaku mulai {{ \Carbon\CarbonImmutable::parse($startDefault)->format('d/m/Y') }} @endif</small><div class="sc-save-buttons"><button class="btn btn-red" type="submit">Simpan Jadwal</button></div></div>
      </form>
    </section>
  @endif
  @endif
</div>
@endsection

@extends('layouts.auth')
@section('title','Perbaikan Pengajuan - SIMPKL')
@section('content')
<div class="form-card">
  <div class="form-intro"><img src="{{ asset('images/logo-kpu.png') }}?v=6901" alt="Logo KPU" width="48"><div><h1>Perbaikan Pengajuan</h1><p>{{ $p->kode }} · {{ $p->jenis }}</p></div></div>
  <div class="notice"><strong>Instruksi perbaikan</strong><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ \App\Services\SimpklDirectRevision::instructions($fields,$r->note) }}</p><small>Berlaku sampai {{ $r->expires_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.</small></div>
  @if($errors->any())<div class="notice notice-error"><strong>Periksa isian berikut:</strong>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
  <form method="post" action="{{ route('revisi.langsung.store',$token) }}" enctype="multipart/form-data" class="form-stack">@csrf
    <div class="form-section-title">Data yang perlu diperbaiki</div>
    <div class="form-grid">
    @foreach($fields as $field)
      @if($field==='periode')
        <div class="field"><label>Tanggal mulai</label><input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai',$p->tanggal_mulai->format('Y-m-d')) }}" min="{{ today()->toDateString() }}" required></div>
        <div class="field"><label>Tanggal selesai</label><input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai',$p->tanggal_selesai->format('Y-m-d')) }}" required></div>
      @elseif($field==='surat_pengantar')
        <div class="field span-full"><label>{{ $labels[$field] }}</label><input type="file" name="surat_pengantar" accept=".pdf,application/pdf" required><small>Unggah dokumen pengganti, PDF maksimal 4 MB.</small></div>
      @elseif($field==='jenis')
        <div class="field"><label>{{ $labels[$field] }}</label><select name="jenis" required>@foreach(['PKL','Magang'] as $jenis)<option value="{{ $jenis }}" @selected(old('jenis',$p->jenis)===$jenis)>{{ $jenis }}</option>@endforeach</select></div>
      @elseif($field==='alasan')
        <div class="field span-full"><label>{{ $labels[$field] }}</label><textarea name="alasan" maxlength="1500" rows="3">{{ old('alasan',$p->alasan) }}</textarea></div>
      @else
        <div class="field"><label>{{ $labels[$field] }}</label><input type="{{ $field==='email'?'email':'text' }}" name="{{ $field }}" value="{{ old($field,$p->{$field}) }}" maxlength="{{ $field==='nis_nim'?50:180 }}" @if($field!=='email') required @endif></div>
      @endif
    @endforeach
    </div>
    <p class="small-muted">Bagian lain tetap menggunakan data sebelumnya. Nomor WhatsApp tidak dapat diubah melalui tautan ini.</p>
    <label class="check-consent"><input type="checkbox" name="persetujuan" value="1" required><span>Saya menyatakan perbaikan ini benar dan siap diverifikasi kembali.</span></label>
    <button class="btn btn-red btn-full" type="submit">Kirim Perbaikan</button>
  </form>
</div>
@endsection

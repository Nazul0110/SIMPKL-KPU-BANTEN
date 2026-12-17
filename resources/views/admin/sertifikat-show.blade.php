@extends('layouts.dashboard')
@section('title','Penerbitan Sertifikat')
@push('simpkl_page_css')<link rel="stylesheet" href="{{ asset('css/simpkl-sertifikat-v650.css') }}?v=6.5.15">@endpush
@section('content')
@php
    $issued = $sertifikat->status === 'diterbitkan';
    $editing = $issued && (request()->query('edit') === '1' || old('mode') === 'revision');
@endphp
<div class="page-heading"><div><h1>{{ $editing ? 'Edit Sertifikat' : 'Penerbitan Sertifikat' }}</h1></div><a class="s65-back" href="{{ route('admin.sertifikat.index') }}">Kembali ke Daftar</a></div>
<div class="s65-wrap s65-two">
<section class="panel s65-card">
  <div class="s65-section-head"><h2>Data Peserta</h2><span @class(['s65-status','done'=>$issued])>{{ $issued ? 'Diterbitkan' : 'Diproses' }}</span></div>
  <div class="s65-info">
    <div><small>Nama Peserta</small><strong>{{ $sertifikat->pengajuan?->nama }}</strong></div>
    <div><small>NIM / NISN</small><strong>{{ $sertifikat->pengajuan?->nis_nim }}</strong></div>
    <div><small>Jenis Kegiatan</small><strong>{{ $sertifikat->pengajuan?->jenis }}</strong></div>
    <div><small>Instansi Pendidikan</small><strong>{{ $sertifikat->pengajuan?->instansi_pendidikan }}</strong></div>
    <div class="s65-wide"><small>Periode</small><strong>{{ $sertifikat->pengajuan?->tanggal_mulai?->format('d/m/Y') }} – {{ $sertifikat->pengajuan?->tanggal_selesai?->format('d/m/Y') }}</strong></div>
    @if($issued)<div class="s65-wide s65-document-meta"><small>Diterbitkan</small><strong>{{ $sertifikat->issued_at?->format('d/m/Y H:i') }} WIB</strong></div>@endif
  </div>
</section>
<section class="panel s65-card">
  <div class="s65-section-head"><h2>Data Penerbitan</h2>@if($issued && !$editing)<a class="s65-btn s65-outline" href="{{ route('admin.sertifikat.show',['sertifikat'=>$sertifikat,'edit'=>1]) }}">Edit Sertifikat</a>@endif</div>
  <form action="{{ route('admin.sertifikat.save',$sertifikat) }}" method="post" id="s65-edit">@csrf
    <input type="hidden" name="mode" value="{{ $editing ? 'revision' : 'draft' }}">
    <input type="hidden" name="revision" value="{{ old('revision',$revision) }}">
    @error('revision')<p class="s65-field-error">{{ $message }} <a href="{{ route('admin.sertifikat.show',['sertifikat'=>$sertifikat,'edit'=>1]) }}">Muat ulang</a></p>@enderror
    <div class="s65-form">
      <label>Nomor Surat / Sertifikat<input name="nomor_surat" maxlength="150" required value="{{ old('nomor_surat',$sertifikat->nomor_surat) }}" @disabled($issued && !$editing)>@error('nomor_surat')<small class="s65-field-error">{{ $message }}</small>@enderror</label>
      <label>Tanggal Terbit<input type="date" name="tanggal_terbit" required max="{{ now()->toDateString() }}" value="{{ old('tanggal_terbit',$sertifikat->tanggal_terbit?->format('Y-m-d')) }}" @disabled($issued && !$editing)></label>
      <label>Tempat Terbit<input name="tempat_terbit" required maxlength="100" value="{{ old('tempat_terbit',$sertifikat->tempat_terbit ?: 'Serang') }}" @disabled($issued && !$editing)></label>
      <label>Jabatan Penandatangan<input value="{{ $issued && !$editing && !$verification ? $sertifikat->pejabat_jabatan : 'Sekretaris KPU Provinsi Banten' }}" readonly></label>
      <label>Nama Sekretaris<input name="pejabat_nama" required maxlength="150" value="{{ old('pejabat_nama',$sertifikat->pejabat_nama ?: (!$issued ? $settings?->nama : '')) }}" @disabled($issued && !$editing)></label>
      <label>Pangkat / Golongan<input name="pejabat_pangkat" maxlength="100" value="{{ old('pejabat_pangkat',$sertifikat->pejabat_pangkat ?? (!$issued ? $settings?->pangkat : '')) }}" @disabled($issued && !$editing)></label>
      <label>NIP <span>(jika ada)</span><input name="pejabat_nip" maxlength="50" value="{{ old('pejabat_nip',$sertifikat->pejabat_nip ?? (!$issued ? $settings?->nip : '')) }}" @disabled($issued && !$editing)></label>
      @if(!$issued || $editing)<label class="s65-full" style="display:flex;align-items:flex-start;gap:10px"><input style="width:auto;min-height:0;margin-top:4px" type="checkbox" name="otorisasi" value="1" @checked(old('otorisasi'))><span>Saya berwenang menerbitkan atau merevisi sertifikat ini dan penayangan data verifikasi publik telah disetujui KPU. @error('otorisasi')<small class="s65-field-error">{{ $message }}</small>@enderror</span></label>@endif
      @if($editing)<label class="s65-full">Alasan Perubahan<textarea name="alasan_revisi" maxlength="500" rows="2" placeholder="Contoh: Koreksi penulisan nama pejabat">{{ old('alasan_revisi') }}</textarea>@error('alasan_revisi')<small class="s65-field-error">{{ $message }}</small>@enderror</label>@endif
    </div>
    <div class="s65-actions s65-footer">
      @if($editing)
        <a class="s65-btn s65-neutral" href="{{ route('admin.sertifikat.show',$sertifikat) }}">Batal</a>
        <button type="submit" name="intent" value="preview" formtarget="_blank" class="s65-btn s65-outline">Pratinjau PDF</button>
        <button type="button" class="s65-btn" data-cert-confirm="revision">Simpan Perubahan</button>
        <button type="submit" hidden id="cert-revision-submit">Simpan</button>
      @elseif(!$issued)
        <button type="submit" name="intent" value="preview" formtarget="_blank" class="s65-btn s65-outline">Pratinjau PDF</button>
        <button type="submit" class="s65-btn s65-neutral">Simpan Data</button>
        <button type="button" class="s65-btn" data-cert-confirm="issue">Terbitkan</button>
        <button type="submit" hidden id="cert-issue-submit" formaction="{{ route('admin.sertifikat.issue',$sertifikat) }}">Terbitkan</button>
      @else
        @if($verification)<a class="s65-btn s65-outline" href="{{ route('sertifikat.verifikasi',['token'=>$verification->token]) }}" target="_blank" rel="noopener noreferrer">Lihat Verifikasi QR</a>@endif
        <a class="s65-btn s65-outline" href="{{ route('admin.sertifikat.preview',$sertifikat) }}" target="_blank" rel="noopener">Lihat Sertifikat PDF</a>
      @endif
    </div>
  </form>
</section>
@if($issued && $history->isNotEmpty())
<section class="panel s65-card s65-history">
  <div class="s65-section-head"><h2>Riwayat Perubahan</h2></div>
  @foreach($history as $change)
  @php
    $before=json_decode($change->sebelum,true) ?: []; $after=json_decode($change->sesudah,true) ?: [];
    $labels=['nomor_surat'=>'Nomor Sertifikat','tanggal_terbit'=>'Tanggal Terbit','tempat_terbit'=>'Tempat Terbit','pejabat_nama'=>'Nama Pejabat','pejabat_jabatan'=>'Jabatan','pejabat_nip'=>'NIP','pejabat_pangkat'=>'Pangkat / Golongan'];
  @endphp
  <details class="s65-history-item"><summary><strong>{{ \Illuminate\Support\Carbon::parse($change->created_at)->format('d/m/Y H:i') }} WIB</strong><span>{{ $change->alasan }}</span></summary>
  <div class="s65-table-scroll"><table class="s65-table"><thead><tr><th>Data</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody>
  @foreach($labels as $key => $label)
    @if(($before[$key] ?? '') !== ($after[$key] ?? ''))
      <tr><td>{{ $label }}</td><td>{{ $before[$key] ?? '—' }}</td><td>{{ $after[$key] ?? '—' }}</td></tr>
    @endif
  @endforeach
  </tbody></table></div></details>
  @endforeach
</section>
@endif
</div>
<dialog id="cert-confirm" class="s65-dialog"><h2 id="cert-confirm-title">Simpan perubahan?</h2><p id="cert-confirm-copy"></p><div class="s65-actions"><button type="button" class="s65-btn s65-neutral" id="cert-cancel">Batal</button><button type="button" class="s65-btn" id="cert-accept">Lanjutkan</button></div></dialog>
<script>
(function(){
 const form=document.getElementById('s65-edit'),dialog=document.getElementById('cert-confirm');
 let target=null;
 document.querySelectorAll('[data-cert-confirm]').forEach(btn=>btn.addEventListener('click',()=>{
   const revision=btn.dataset.certConfirm==='revision';
   const reason=form.elements.alasan_revisi;
   if(revision&&reason){reason.required=true;if(!reason.value.trim()){reason.setCustomValidity('Isi alasan perubahan.');}else{reason.setCustomValidity('');}}
   const approval=form.elements.otorisasi;if(approval&&!approval.checked){approval.focus();alert('Konfirmasi otorisasi penerbitan terlebih dahulu.');return;}
   const valid=form.reportValidity();if(reason){reason.required=false;reason.setCustomValidity('');}if(!valid)return;
   target=document.getElementById(revision?'cert-revision-submit':'cert-issue-submit');
   document.getElementById('cert-confirm-title').textContent=revision?'Simpan perubahan?':'Terbitkan sertifikat?';
   document.getElementById('cert-confirm-copy').textContent=revision?'Sertifikat terbaru menggantikan dokumen sebelumnya dan QR lama tidak lagi berlaku.':'Sertifikat akan tersedia pada akun peserta.';
   document.getElementById('cert-accept').textContent=revision?'Simpan Perubahan':'Terbitkan';
   dialog.showModal();
 }));
 document.getElementById('cert-cancel').addEventListener('click',()=>dialog.close());
 document.getElementById('cert-accept').addEventListener('click',()=>{dialog.close();if(target)form.requestSubmit(target);});
})();
</script>
@endsection

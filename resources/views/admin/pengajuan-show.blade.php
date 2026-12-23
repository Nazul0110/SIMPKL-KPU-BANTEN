@extends('layouts.dashboard')
@section('title','Detail Pengajuan')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-pengajuan-v65193.css') }}?v=6.5.19.3">
<style>
.pd193 #revision-fields-v6525{min-width:0;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px 10px;margin:0;}
.pd193 #revision-fields-v6525[hidden]{display:none!important;}
.pd193 #revision-fields-v6525 legend{padding:0 4px;font-weight:650;font-size:12px;color:var(--pd-ink);}
.pd193 #revision-fields-v6525 .small-muted{margin:0 0 6px;font-size:11px;line-height:1.4;}
.pd193 .pd193-revision-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2px 8px;}
.pd193 #revision-fields-v6525 .pd193-revision-option{display:flex;align-items:center;gap:6px;min-width:0;min-height:28px;height:auto;margin:0!important;padding:3px 0;line-height:1.35;font-size:12px;font-weight:400;cursor:pointer;}
.pd193 #revision-fields-v6525 input[type=checkbox]{appearance:auto!important;width:15px!important;height:15px!important;min-width:15px!important;min-height:15px!important;max-width:15px!important;max-height:15px!important;flex:0 0 15px;margin:0!important;padding:0!important;accent-color:#a90d27;box-shadow:none!important;}
.pd193 .pd193-revision-option span{min-width:0;overflow-wrap:anywhere;}
@media(max-width:390px){.pd193 .pd193-revision-grid{grid-template-columns:minmax(0,1fr);}}
.pd193 .link854-box{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:8px 0}
.pd193 .link854-mask{min-width:135px;flex:1;overflow-wrap:anywhere;line-height:1.55;font-size:13px;font-weight:500;background:#f7f9fc;border:1px solid #dce3eb;color:#30465c;border-radius:8px;padding:11px 12px}
.pd193 .link854-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:10px 0 0}
.pd193 .link854-foot p,.pd193 .link854-foot form{margin:0}
.pd193 .link854-renew{font:inherit;font-weight:650;font-size:13px;color:#8b1e2c;background:none;border:0;padding:6px 0;cursor:pointer}
.pd193 .link854-renew:hover{text-decoration:underline}
</style>
@endpush
@section('content')
@php
    $statusLabels = ['menunggu'=>'Menunggu Verifikasi','diterima'=>'Diterima','ditolak'=>'Ditolak','revisi'=>'Perlu Revisi'];
    $statusLabel = $statusLabels[$pengajuan->status] ?? 'Tidak diketahui';
    $canDecide = in_array($pengajuan->status, ['menunggu','revisi'], true);
    $canResend = in_array($pengajuan->status, ['diterima','ditolak','revisi'], true);
    $participant = $pengajuan->user;
    $pendingActivation = $participant && !$participant->is_active && !$participant->activated_at && !$participant->manual_deactivated_at;
    if ($pengajuan->status === 'diterima') $canResend = $pendingActivation;
    $today = now('Asia/Jakarta')->toDateString();
    $start = $pengajuan->tanggal_mulai->toDateString();
    $end = $pengajuan->tanggal_selesai->toDateString();
    $period = $pengajuan->status !== 'diterima' ? 'Belum disetujui' : ($today < $start ? 'Belum mulai' : ($today > $end ? 'Selesai' : 'Berlangsung'));
    $account = $participant ? ($participant->is_active ? 'Aktif' : ($participant->activated_at ? 'Nonaktif' : 'Menunggu aktivasi')) : null;
    $dateLabel = fn($date) => $date ? $date->copy()->locale('id')->translatedFormat('d F Y') : '—';
    $timeLabel = fn($date) => $date ? $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB' : '—';
    $waTypes = ['pengajuan'=>'Pengajuan Masuk','diterima'=>'Pengajuan Diterima','ditolak'=>'Pengajuan Ditolak','revisi'=>'Permintaan Revisi'];
@endphp
<div class="pd193">
  <div class="page-heading pd193-heading"><div><a class="back-link" href="{{ route('admin.pengajuan') }}">← Pengajuan Masuk</a><h1>Detail Pengajuan</h1></div><span class="status status-{{ $pengajuan->status }}">{{ $statusLabel }}</span></div>
  <section class="panel pd193-profile">
    <div class="pd193-person">
      @if($participant && $participant->profile_photo_path)
        <img class="pd193-avatar" src="{{ route('profil.foto', $participant) }}" alt="" width="48" height="48">
      @else
        <span class="pd193-avatar pd193-initial" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($pengajuan->nama,0,1)) }}</span>
      @endif
      <div class="pd193-person-info"><h2>{{ $pengajuan->nama }}</h2><p>{{ $pengajuan->instansi_pendidikan }} · {{ $pengajuan->jurusan }}</p><span class="pd193-type">{{ $pengajuan->jenis }}</span></div>
    </div>
    @if($participant && $pengajuan->status === 'diterima')
      <a class="btn btn-outline btn-small" href="{{ route('admin.laporan.detail', $participant) }}">Laporan Kehadiran →</a>
    @endif
  </section>
  <div class="pd193-columns">
    <div class="pd193-stack">
      <section class="panel pd193-panel">
        <div class="panel-head"><h2>Informasi Pemohon</h2></div>
        <div class="pd193-group"><h3>Identitas</h3>
          <div class="pd193-fields">
            <div><small>Nama Lengkap</small><strong>{{ $pengajuan->nama }}</strong></div>
            <div><small>NIM / NISN</small><strong>{{ $pengajuan->nis_nim }}</strong></div>
            <div><small>Jenis Kegiatan</small><strong>{{ $pengajuan->jenis }}</strong></div>
            <div><small>Jurusan</small><strong>{{ $pengajuan->jurusan }}</strong></div>
            <div class="pd193-full"><small>Instansi Pendidikan</small><strong>{{ $pengajuan->instansi_pendidikan }}</strong></div>
          </div>
        </div>
        <div class="pd193-group"><h3>Periode Kegiatan</h3>
          <div class="pd193-fields">
            <div><small>Tanggal Mulai</small><strong>{{ $dateLabel($pengajuan->tanggal_mulai) }}</strong></div>
            <div><small>Tanggal Selesai</small><strong>{{ $dateLabel($pengajuan->tanggal_selesai) }}</strong></div>
            <div><small>Status Periode</small><strong class="{{ $period === 'Berlangsung' ? 'pd193-positive' : '' }}">{{ $period }}</strong></div>
          </div>
        </div>
        <div class="pd193-group"><h3>Kontak</h3>
          <div class="pd193-fields">
            <div><small>WhatsApp Utama</small><strong>{{ $pengajuan->whatsapp ?: '—' }}</strong></div>
            <div><small>WhatsApp Alternatif</small><strong>{{ $pengajuan->whatsapp_alternatif ?: '—' }}</strong></div>
            <div><small>Email</small><strong>{{ $pengajuan->email ?: '—' }}</strong></div>
          </div>
        </div>
        <div class="pd193-group"><h3>Tujuan Kegiatan</h3><p class="pd193-note">{{ $pengajuan->alasan ?: '—' }}</p></div>
      </section>
      <section class="panel pd193-panel">
        <div class="panel-head"><h2>Dokumen Pengajuan</h2></div>
        <div class="pd193-document">
          <div class="pd193-file"><span class="pd193-file-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h4M9 12h6M9 16h6"/></svg></span><div><strong>Surat Pengantar</strong><small>Dokumen PDF</small></div></div>
          @if($pengajuan->surat_pengantar)
            <div class="pd193-actions"><a class="btn btn-outline btn-small" href="{{ route('admin.pengajuan.surat', ['pengajuan'=>$pengajuan, 'preview'=>'1']) }}" target="_blank" rel="noopener noreferrer">Lihat PDF</a><a class="btn btn-outline btn-small" href="{{ route('admin.pengajuan.surat',$pengajuan) }}">Unduh</a></div>
          @else
            <span class="pd193-muted">Tidak tersedia</span>
          @endif
        </div>
      </section>
      @if($participant)
      <section class="panel pd193-panel">
        <div class="panel-head"><h2>Akun Peserta</h2><a class="btn btn-outline btn-small" href="{{ route('admin.peserta', ['status'=>$today > $end ? 'selesai' : 'aktif']) }}">Kelola Akun →</a></div>
        <div class="pd193-fields"><div><small>NIM / NISN (Login)</small><strong>{{ $pengajuan->nis_nim }}</strong></div><div><small>Status Akun</small><strong class="{{ $participant->is_active ? 'pd193-positive' : '' }}">{{ $account }}</strong></div></div>
        @if($pendingActivation && $participant->role === 'peserta' && $pengajuan->status === 'diterima')
          @php
            $expired854 = !$participant->activation_expires_at || $participant->activation_expires_at->isPast();
            $activation854 = null;
            if (!$expired854 && $participant->activation_hash) {
                try {
                    $token854 = (string) $participant->activation_token;
                    if (hash_equals($participant->activation_hash, hash('sha256', $token854))) {
                        $activation854 = \App\Services\SimpklPortalUrl::activationForAdmin(
                            \App\Models\WhatsAppSetting::query()->whereKey(1)->value('public_url'), $token854
                        );
                    }
                } catch (\Illuminate\Contracts\Encryption\DecryptException $error) {
                    $activation854 = null;
                }
            }
          @endphp
          <div class="pd193-group"><h3>Tautan Aktivasi</h3>
            @if($activation854)
              <div class="link854-box">
                <div class="link854-mask">{{ \Illuminate\Support\Str::beforeLast($activation854, '/') }}/••••••••</div>
                <input type="hidden" id="activation-url" value="{{ $activation854 }}">
                <button class="btn btn-outline btn-small" type="button" data-copy-target="activation-url" aria-label="Salin tautan aktivasi lengkap">Salin</button>
              </div>
            @elseif($expired854)
              <p class="small-muted">Tautan kedaluwarsa atau belum dibuat. Buat tautan baru untuk peserta ini.</p>
            @else
              <p role="alert" class="small-muted">Tautan belum tersedia. Minta pengelola memeriksa alamat HTTPS SIMPKL dan konfigurasi akun.</p>
            @endif
            <div class="link854-foot">
              @if($activation854)<p class="small-muted">Rahasia · Berlaku sampai {{ $timeLabel($participant->activation_expires_at) }}</p>@endif
              <form method="POST" action="{{ route('admin.pengajuan.renew-activation', $pengajuan) }}" data-confirm="Tautan sebelumnya akan langsung dibatalkan. Tautan pengganti tidak dikirim otomatis. Lanjutkan?" data-simpkl-dialog-title="Buat tautan aktivasi baru?" data-simpkl-dialog-confirm="Buat Tautan Baru">
                @csrf
                <input type="hidden" name="renew_activation" value="1">
                <button type="submit" class="link854-renew">Buat Tautan Baru</button>
              </form>
            </div>
          </div>
        @endif
      </section>
      @endif
    </div>
    <div class="pd193-stack">
      <section class="panel pd193-panel">
        <div class="panel-head"><h2>Keputusan Pengajuan</h2></div>
        <div class="pd193-decision"><span class="status status-{{ $pengajuan->status }}">{{ $statusLabel }}</span>@if($pengajuan->reviewed_at)<small>{{ $timeLabel($pengajuan->reviewed_at) }}</small>@endif</div>
        @if($pengajuan->catatan_admin)<div class="pd193-group"><h3>Catatan Admin</h3><p class="pd193-note">{{ $pengajuan->catatan_admin }}</p></div>@endif
        @if($canDecide)
          <form method="post" action="{{ route('admin.pengajuan.decide',$pengajuan) }}" class="form-stack" data-confirm="Terima pengajuan ini dan buat akun peserta? Keputusan akhir tidak dapat dibatalkan."><input type="hidden" name="status" value="diterima">@csrf<button class="btn btn-green btn-full" type="submit">Terima &amp; Buat Akun</button></form>
          <div class="subtle-divider">Keputusan lainnya</div>
          <form method="post" action="{{ route('admin.pengajuan.decide',$pengajuan) }}" class="form-stack" data-confirm="Simpan keputusan untuk pengajuan ini?">@csrf
            <div class="field"><label for="pd193-status">Jenis Keputusan</label><select id="pd193-status" name="status" required><option value="revisi" @selected(old('status','revisi')==='revisi')>Minta Revisi</option><option value="ditolak" @selected(old('status')==='ditolak')>Tolak Pengajuan</option></select></div>
            <fieldset id="revision-fields-v6525" class="pd193-revision-fields">
              <legend>Bagian yang boleh diperbaiki</legend>
              <p class="small-muted">Pilih minimal satu bagian.</p>
              <div class="pd193-revision-grid">
                @foreach(\App\Services\SimpklDirectRevision::LABELS as $key=>$label)
                  <label class="pd193-revision-option"><input type="checkbox" name="revision_fields[]" value="{{ $key }}" @checked(in_array($key,(array)old('revision_fields',[]),true))><span>{{ $label }}</span></label>
                @endforeach
              </div>
            </fieldset>
            <script>document.addEventListener('DOMContentLoaded',function(){var select=document.getElementById('pd193-status'),fields=document.getElementById('revision-fields-v6525');function update(){fields.hidden=select.value!=='revisi';fields.disabled=fields.hidden;var note=document.getElementById('pd193-catatan'),label=document.getElementById('pd193-catatan-label');note.required=select.value==='ditolak';label.textContent=note.required?'Alasan Penolakan (wajib)':'Catatan Tambahan (opsional)';note.placeholder=note.required?'Tuliskan alasan penolakan':'Instruksi tambahan jika diperlukan';}select.addEventListener('change',update);update();});</script>
            <div class="field"><label id="pd193-catatan-label" for="pd193-catatan">Catatan Tambahan (opsional)</label><textarea id="pd193-catatan" name="catatan_admin" maxlength="1500" rows="3" placeholder="Instruksi tambahan jika diperlukan">{{ old('catatan_admin') }}</textarea></div>
            <button type="submit" class="btn btn-outline btn-full">Simpan Keputusan</button>
          </form>
        @endif
      </section>
      <section class="panel pd193-panel">
        <div class="panel-head"><h2>Riwayat Pengajuan</h2></div>
        @php
          $revisionHistory = \App\Models\SimpklRevisionRequest::where('pengajuan_id',$pengajuan->id)->latest('id')->limit(20)->get();
        @endphp
        @if($pengajuan->status==='revisi')
          @php
            $activeRevision = \App\Services\SimpklDirectRevision::current($pengajuan);
          @endphp
          @if($activeRevision)
            <p class="small-muted">Tautan revisi aktif sampai {{ $timeLabel($activeRevision->expires_at) }}. Gunakan Kirim Ulang Keputusan untuk mengirim kembali tautan yang sama.</p>
          @else
            <p class="small-muted">Tautan belum tersedia atau kedaluwarsa. Pilih Minta Revisi kembali untuk menerbitkan tautan baru.</p>
          @endif
        @endif
        @foreach($revisionHistory as $rev)
          <details style="border-bottom:1px solid #e2e8f0;padding:12px 0">
            <summary style="cursor:pointer;font-weight:600">{{ $rev->submitted_at ? 'Pengajuan telah direvisi' : ($rev->revoked_at ? 'Permintaan dibatalkan' : ($rev->expires_at->isPast() ? 'Permintaan kedaluwarsa' : 'Revisi diminta')) }} · {{ $timeLabel($rev->submitted_at ?? $rev->created_at) }}</summary>
            <p class="pd193-note">{{ $rev->note }}</p>
            <p class="small-muted">{{ implode(', ',array_map(fn($key)=>\App\Services\SimpklDirectRevision::LABELS[$key]??$key,$rev->fields)) }}</p>
            @foreach($rev->changes ?? [] as $key=>$change)
              <div style="padding:8px 0;overflow-wrap:anywhere"><strong>{{ \App\Services\SimpklDirectRevision::LABELS[$key] ?? (['tanggal_mulai'=>'Tanggal mulai','tanggal_selesai'=>'Tanggal selesai'][$key] ?? $key) }}</strong><div class="small-muted">Sebelum: {{ $change['before'] ?? '—' }}</div><div>Sesudah: {{ $change['after'] ?? '—' }}</div></div>
            @endforeach
          </details>
        @endforeach
        <ol class="pd193-timeline">
          @if($pengajuan->reviewed_at && $pengajuan->status !== 'menunggu')
            <li><span class="pd193-dot {{ $pengajuan->status === 'diterima' ? 'pd193-dot-ok' : '' }}"></span><div><strong>{{ $pengajuan->status === 'revisi' ? 'Revisi diminta' : 'Pengajuan '.strtolower($statusLabel) }}</strong><small>{{ $timeLabel($pengajuan->reviewed_at) }}</small></div></li>
          @endif
          <li><span class="pd193-dot"></span><div><strong>Pengajuan masuk</strong><small>{{ $timeLabel($pengajuan->created_at) }}</small></div></li>
        </ol>
        @php
          $wa = $pengajuan->whatsappLogs->first();
        @endphp
        @if($wa)
          @php
            $receipt = \App\Services\WahaReceipt::display($wa->status, $wa->waha_ack === null ? null : (int)$wa->waha_ack);
            $receiptLabel = $wa->status === 'simulasi' ? 'Tidak terkirim' : $receipt[0];
            $receiptStyle = $wa->status === 'simulasi' ? 'pending' : $receipt[1];
          @endphp
          <div style="border-top:1px solid #e2e8f0;padding-top:10px;margin-top:10px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
            <span class="small-muted">{{ $waTypes[$wa->jenis] ?? 'Notifikasi terakhir' }}</span>
            <span class="pd193-wa-state pd193-wa-{{ $receiptStyle }}">{{ $receiptLabel }}</span>
          </div>
        @endif
        @if(!\App\Models\WhatsAppSetting::query()->whereKey(1)->value('enabled'))
          <p class="small-muted" style="margin-top:8px">Notifikasi otomatis nonaktif. <a href="{{ route('admin.whatsapp') }}">Pengaturan</a></p>
        @endif
        @if($canResend)
          <form class="pd193-resend" method="post" action="{{ route('admin.pengajuan.resend',$pengajuan) }}" data-confirm="Kirim ulang notifikasi kepada peserta? Pesan dapat diterima lebih dari satu kali.">@csrf<button type="submit" class="btn btn-outline btn-full">{{ $pendingActivation && $pengajuan->status === 'diterima' ? 'Kirim Ulang Aktivasi' : 'Kirim Ulang Keputusan' }}</button></form>
        @endif
      </section>
    </div>
  </div>
</div>
@endsection

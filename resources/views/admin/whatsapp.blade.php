@extends('layouts.dashboard')
@section('title', 'Pengaturan WhatsApp')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-whatsapp-v652.css') }}?v=6.5.2">
<link rel="stylesheet" href="{{ asset('css/simpkl-whatsapp-v654.css') }}?v=6.8.4.5">
<link rel="stylesheet" href="{{ asset('css/simpkl-whatsapp-v655.css') }}?v=8.5.4">
<style>
#wa43-standard[hidden]{display:none!important}#wa43-standard{margin:0;white-space:normal;text-align:center}#wa43-editor-text{min-height:100px}#wa710-cancel-open[hidden],#wa6523-open[hidden]{display:none!important}
#wa838-number-field[hidden],#wa6845-switch[hidden],.wa655-avatar [hidden]{display:none!important}.wa655-avatar{position:relative}.wa655-avatar img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}.wa43-preview{background:#eef2ed;color:#23352e;max-height:none;overflow:visible;padding:15px;line-height:1.6;font-size:13px}.wa43-preview strong{font-weight:700}.wa658-reason{display:block;font-size:11px;line-height:1.35;color:#98606a;margin-top:4px;max-width:180px;overflow-wrap:anywhere}.wa43-tokens button[hidden],.wa658-reason[hidden]{display:none!important}
 .wa6523-status{margin:16px 0;padding:14px 16px;border:1px solid #e1e7ee;border-radius:9px}.wa6523-status h3{font-size:14px;margin:0 0 10px;color:#233b59}.wa6523-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.wa6523-grid span{display:block;font-size:12px;color:#64748b}.wa6523-grid strong{display:block;margin-top:5px;font-size:13px;color:#53657a}.wa6523-grid strong[data-ok="1"]{color:#217c58}.wa6523-grid strong[data-ok="0"]{color:#a32238}.wa6523-disconnect{color:#962529!important}.wa6523-actions{display:flex;flex-wrap:wrap;gap:8px}.wa6523-confirm{padding:14px 18px}.wa6523-confirm p{margin:0 0 12px}.wa6523-confirm label{display:flex;gap:8px;align-items:center}.wa6523-confirm footer{display:flex;justify-content:flex-end;gap:8px;margin-top:16px}@media(max-width:760px){.wa6523-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}

#wa659-connection.wa839-checking{background:#f1f4f7;color:#52657b}.wa6523-grid strong[data-ok="pending"]{color:#52657b}
.wa43-heading{flex-wrap:wrap;align-items:center}
#wa43-settings,.wa43-panel{min-width:0;max-width:100%}
.wa43-panel.wa41-card{padding:clamp(14px,2.3vw,24px)}
.wa43-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px;max-width:100%;overflow:visible}
.wa43-tabs button{min-width:0;white-space:normal;min-height:44px;padding:10px 8px;line-height:1.35;text-align:center}
#wa43-panel-notifikasi .wa43-panel-head{margin-bottom:16px;gap:10px}
#wa43-panel-notifikasi .wa43-filter{display:grid;grid-template-columns:auto minmax(0,260px);gap:12px;align-items:center;margin-bottom:16px}
#wa43-panel-notifikasi .wa43-filter select{min-width:0;width:100%;min-height:44px}
#wa43-panel-notifikasi .wa43-rule{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:center;padding:12px 16px;min-height:62px;box-sizing:border-box}
#wa43-panel-notifikasi .wa43-rule-label{gap:4px;overflow-wrap:anywhere}
#wa43-panel-notifikasi .wa43-rule-label strong{font-size:14px;line-height:1.45;font-weight:650;color:#26384e}
#wa43-panel-notifikasi .wa43-rule-state{font-size:12px;line-height:1.4;color:#65758a}
#wa43-panel-notifikasi .wa43-rule-state.is-on{color:#24734f}
#wa43-panel-notifikasi .wa43-rule-controls{gap:10px;align-items:center;justify-content:flex-end}
#wa43-panel-notifikasi .wa43-mini-switch{width:44px;height:44px;justify-content:center}
#wa43-panel-notifikasi .wa43-mini-switch span{width:36px;height:22px;position:relative}
#wa43-panel-notifikasi .wa43-mini-switch input{z-index:1;inset:0}
#wa43-panel-notifikasi .wa43-mini-switch span:after{width:16px;height:16px;left:3px;top:3px}
#wa43-panel-notifikasi .wa43-mini-switch input:checked+span:after{left:17px}
#wa43-panel-notifikasi .wa43-edit{min-width:56px;min-height:44px;padding:8px 12px;font-size:13px}
#wa43-panel-notifikasi .wa43-actions-bottom{margin-top:16px}
#wa43-editor{width:min(880px,calc(100% - 32px));max-height:calc(100vh - 32px);max-height:calc(100dvh - 32px);overflow:hidden!important;box-sizing:border-box;padding:0}
#wa43-editor[open]{display:flex;flex-direction:column}
#wa43-editor .wa43-modal-header,#wa43-editor .wa43-modal-footer{flex:0 0 auto;padding:14px 22px;gap:10px}
#wa43-editor .wa43-modal-header h2{font-size:17px;line-height:1.4;min-width:0;overflow-wrap:anywhere}
#wa43-editor .wa43-icon-close{flex:0 0 44px;width:44px;height:44px;border-radius:7px;display:grid;place-items:center}
#wa43-editor .wa43-icon-close:hover{background:#f2f4f7}
#wa43-editor .wa43-modal-body{flex:1 1 auto;min-height:0;max-height:none;overflow-y:auto;overflow-x:hidden;padding:20px 22px;overscroll-behavior:contain}
#wa43-editor .wa43-editor-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:20px;align-items:start}
#wa43-editor .wa43-editor-grid>*{min-width:0}
#wa43-editor .wa43-editor-label{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
#wa43-editor .wa43-editor-label label,#wa43-editor .wa43-preview-title{font-size:13px;font-weight:650;color:#34475e;line-height:1.5}
#wa43-editor .wa43-editor-label button{min-height:36px;font-size:12px}
#wa43-editor-text{min-height:230px;line-height:1.65;font-size:14px;resize:vertical;max-width:100%;margin:0}
#wa43-editor .wa43-preview-title{margin:0 0 10px}
#wa43-editor .wa43-preview{min-height:100px;max-height:none;overflow:visible;line-height:1.65;font-size:14px;padding:16px;border:1px solid #dce7dd;border-radius:9px;white-space:pre-wrap;overflow-wrap:anywhere}
#wa43-editor .wa43-insert{margin-bottom:0}
#wa43-editor .wa43-insert summary{min-height:32px;line-height:32px;font-size:13px}
#wa43-editor .wa43-tokens button{min-height:36px;font-size:12px}
#wa43-editor .wa43-modal-footer button{min-height:44px;font-size:13px}
#wa43-editor [hidden]{display:none!important}
@media(max-width:760px){
 .wa43-panel.wa41-card{padding:14px}
 .wa43-heading{gap:8px}
 #wa43-panel-notifikasi .wa43-filter{grid-template-columns:minmax(0,1fr);gap:6px}
 #wa43-panel-notifikasi .wa43-rule{padding:10px 11px;gap:8px}
 #wa43-panel-notifikasi .wa43-rule-controls{gap:4px}
 #wa43-panel-notifikasi .wa43-rule-label strong{font-size:13px}
 #wa43-panel-notifikasi .wa43-edit{min-width:50px;padding-inline:9px}
 #wa43-panel-notifikasi .wa43-actions-bottom button{width:100%;min-height:44px}
 .wa43-actions>.wa41-button{min-height:44px}
 #wa43-editor{width:calc(100% - 24px);max-height:calc(100vh - 24px);max-height:calc(100dvh - 24px)}
 #wa43-editor .wa43-modal-header,#wa43-editor .wa43-modal-body,#wa43-editor .wa43-modal-footer{padding-left:15px;padding-right:15px}
 #wa43-editor .wa43-editor-grid{grid-template-columns:minmax(0,1fr);gap:18px}
 #wa43-editor-text{font-size:16px;min-height:150px}
 #wa43-editor .wa43-modal-footer{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.4fr);padding-bottom:max(12px,env(safe-area-inset-bottom))}
 #wa43-editor .wa43-modal-footer button{width:100%;min-width:0;white-space:normal}
 #wa43-editor .wa43-preview{font-size:14px;padding:13px}
 #wa43-panel-manual .wa43-panel-head{flex-wrap:wrap;gap:8px}
 #wa43-panel-koneksi .wa6523-status{padding:12px}
}
@media(max-width:340px){#wa43-panel-notifikasi .wa43-rule{grid-template-columns:minmax(0,1fr);gap:4px}#wa43-panel-notifikasi .wa43-rule-controls{justify-content:flex-start}}
#wa853-test[aria-busy="true"] svg{animation:wc854-rotate 1s linear infinite}
@keyframes wc854-rotate{to{transform:rotate(360deg)}}
</style>
@endpush
@section('content')
<div class="page-heading wa43-heading"><div><h1>Pengaturan WhatsApp</h1></div>
  <span id="wa659-connection" role="status" data-url="{{ route('admin.whatsapp.connection.status') }}" data-number="{{ $setting->sender_number }}" data-disconnect="{{ $disconnectPending ? '1' : '0' }}" data-session="{{ $setting->session }}" data-gateway="{{ $gateway }}" class="wa41-badge {{ $connected ? 'wa41-online' : 'wa839-checking' }}">{{ $disconnectPending ? 'Memutuskan koneksi' : ($pairToken ? 'Menghubungkan' : ($connected ? 'Terhubung' : 'Memeriksa koneksi')) }}</span>
</div>
@if(session('wa711_status'))
<div id="wa711-result" class="wa43-connection-note" role="status">{{ $reconciliationResult==='DISCONNECTED' ? 'Nomor WhatsApp telah diputuskan. Notifikasi otomatis nonaktif.' : session('wa711_status') }}</div>
@endif
<div id="wa6843-expired" class="wa43-connection-note" role="alert" hidden>Sesi admin berakhir. Muat ulang halaman dan masuk kembali jika diperlukan. Perubahan yang belum disimpan tidak dikirim ulang. <a href="{{ route('admin.whatsapp', ['tab'=>'koneksi']) }}">Muat ulang halaman</a></div>

<nav class="wa43-tabs" role="tablist" aria-label="Menu pengaturan WhatsApp">
  <button type="button" role="tab" id="wa43-tab-koneksi" data-tab="koneksi" aria-controls="wa43-panel-koneksi" aria-selected="true">Koneksi</button>
  <button type="button" role="tab" id="wa43-tab-notifikasi" data-tab="notifikasi" aria-controls="wa43-panel-notifikasi" aria-selected="false">Notifikasi</button>
  <button type="button" role="tab" id="wa43-tab-manual" data-tab="manual" aria-controls="wa43-panel-manual" aria-selected="false">Pesan Manual</button>
</nav>

<dialog id="wa6523-disconnect" class="wa43-dialog" aria-labelledby="wa6523-disconnect-title">
  <form method="POST" action="{{ route('admin.whatsapp.pair.disconnect') }}">
    @csrf
    <input type="hidden" name="expected_number" id="wa710-saved" value="{{ $setting->sender_number }}">
    <input type="hidden" name="expected_actual" id="wa710-actual" value="{{ $actualNumber }}">
    <input type="hidden" name="pair_token" id="wa710-disconnect-token" value="{{ $pairToken }}">
    <div class="wa43-modal-header"><h2 id="wa6523-disconnect-title">Putuskan Koneksi</h2></div>
    <div class="wa6523-confirm"><p><span id="wa710-disconnect-number">{{ ($actualNumber ?? $setting->sender_number) ? "+".($actualNumber ?? $setting->sender_number) : "Koneksi WhatsApp" }}</span> akan dilepas. Penautan dibatalkan, notifikasi otomatis dinonaktifkan, dan pesan yang masih menunggu tidak dikirim.</p>
      <label><input type="checkbox" name="confirm" value="1" required> Saya menyetujui pemutusan koneksi.</label>
      <footer><button type="button" id="wa6523-cancel" class="wa41-button wa41-secondary">Batal</button><button type="submit" class="wa41-button wa41-primary">Putuskan</button></footer>
    </div>
  </form>
</dialog>
<dialog id="wa710-cancel-dialog" class="wa43-dialog" aria-labelledby="wa710-cancel-title">
  <form method="POST" action="{{ route('admin.whatsapp.pair.disconnect') }}">
    @csrf
    <input type="hidden" name="operation" value="cancel">
    <input type="hidden" name="confirm" value="1">
    <input type="hidden" name="pair_token" id="wa710-cancel-token" value="{{ $pairToken }}">
    <div class="wa43-modal-header"><h2 id="wa710-cancel-title">Batalkan Penautan</h2></div>
    <div class="wa6523-confirm"><p>Proses penautan di SIMPKL akan dibatalkan untuk semua administrator. Jangan gunakan QR atau kode sebelumnya. Nomor yang sudah tertaut tidak dilepas.</p>
      <footer><button type="button" id="wa710-cancel-close" class="wa41-button wa41-secondary">Kembali</button><button type="submit" class="wa41-button wa41-primary">Batalkan Penautan</button></footer>
    </div>
  </form>
</dialog>
<form id="wa43-settings" method="POST" action="{{ route('admin.whatsapp.save') }}">
  @csrf
  <section id="wa43-panel-koneksi" class="wa43-panel" role="tabpanel" aria-labelledby="wa43-tab-koneksi" data-panel="koneksi">
    <div class="wc854">
      <div class="panel wc854-account">
        <div class="wm854-head"><h2>Akun pengirim</h2></div>
        <div class="wa655-profile">
      <div class="wa655-avatar">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" @if($profilePicture) hidden @endif><circle cx="12" cy="8" r="3.5"/><path d="M5 20v-2a7 7 0 0 1 14 0v2"/></svg>
        @if($profilePicture)<img src="{{ $profilePicture }}" alt="Foto profil WhatsApp" referrerpolicy="no-referrer">@endif
      </div>
      <div class="wa655-profile-info"><strong id="wa711-profile-name">{{ $profileName ?: ($connected ? 'Profil belum terbaca' : 'WhatsApp') }}</strong><span id="wa711-profile-number">{{ $setting->sender_number ? '+'.$setting->sender_number.($connected ? '' : ' — terakhir tersimpan') : 'Belum terhubung' }}</span></div>
      <button type="button" class="wa41-button wa41-secondary" id="wa655-open" @if(!$connected) disabled @endif>Edit Profil</button>
    </div>
        <div class="wa41-fields wa43-connection-fields">
      <div class="wa41-field">
        <label for="wa43-name">Nama Pengirim</label>
        <input id="wa43-name" name="display_name" type="text" maxlength="90" required value="{{ old('display_name', $setting->display_name ?: 'SIMPKL KPU Provinsi Banten') }}">
      </div>
      <div class="wa41-field">
        <label for="wa43-number">Nomor Pengirim</label>
        <select id="wa43-number" name="sender_session" aria-label="Nomor pengirim tertaut"><option value="{{ $setting->session }}" selected>{{ $setting->sender_number ? '+'.$setting->sender_number.($connected ? '' : ' — terakhir tersimpan') : 'Belum terhubung' }}</option></select>
      </div>
    </div>
        <div class="wc854-actions"><button type="button" id="wa654-open" @disabled($disconnectPending || $gateway==='CHECKING') class="wa41-button wa41-secondary">{{ $connected ? 'Ganti Nomor' : 'Hubungkan Nomor' }}</button>
      <button type="button" id="wa710-cancel-open" class="wa41-button wa41-secondary wa6523-disconnect" @if(!$pairToken) hidden @endif>Batalkan Penautan</button>
      <button type="button" id="wa6523-open" @disabled($gateway==='CHECKING') class="wa41-button wa41-secondary wa6523-disconnect" @if(!$setting->sender_number && !$actualNumber && !$pairToken) hidden @endif>Putuskan Koneksi</button></div>
      </div>
      <div class="panel wc854-health">
        <div class="wm854-head">
          <h2>Status pengiriman</h2><button type="button" id="wa853-test" class="wa41-button wa41-secondary" disabled>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5 8a8 8 0 0 1 14-1l1 5M4 12l1 5a8 8 0 0 0 14-1"/></svg>
          <span>Periksa koneksi</span>
        </button>
        </div>
        <div class="wc854-states">
          <div class="wc854-readout"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H9l-5 4v-4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/><path d="m8 11 3 3 5-6"/></svg><span>Layanan pesan</span><strong data-wa6523="gateway" data-ok="pending">Memeriksa</strong></div>
          <div class="wc854-readout"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2M10 5h4"/></svg><span>Nomor WhatsApp</span><strong data-wa6523="number" data-ok="pending">Memeriksa</strong></div>
          <div class="wc854-readout"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2.2"/></svg><span>Pengiriman terjadwal</span><strong data-wa6523="scheduler" data-ok="{{ $scheduler==='ACTIVE' ? '1' : 'pending' }}">{{ $scheduler==='ACTIVE' ? 'Berjalan' : 'Belum terpantau' }}</strong></div>
          <div class="wc854-readout"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 6-3 6-3 8h18c0-2-3-2-3-8ZM10 21h4"/></svg><span>Notifikasi otomatis</span><strong data-wa6523="enabled" data-ok="{{ $setting->enabled ? '1' : 'pending' }}">{{ $setting->enabled ? 'Aktif' : 'Nonaktif' }}</strong></div>
        </div>
        <p id="wa853-time" role="status" aria-live="polite">Memeriksa koneksi…</p>
        <div id="wa659-note" class="wa43-connection-note" role="status" @if($connected) hidden @endif>{{ $connected ? '' : ($notice ?: 'Nomor WhatsApp perlu dihubungkan.') }}</div>
      </div>
      <div class="panel wc854-options">
        <div class="wm854-head"><h2>Preferensi pengiriman</h2></div>
        <div class="wc854-switches">
          <label for="wa43-enabled">
            <span><strong>Notifikasi otomatis</strong><small>Kirim pemberitahuan sesuai jenis pesan yang aktif di tab Notifikasi.</small></span>
            <input type="checkbox" role="switch" id="wa43-enabled" name="enabled" value="1" @checked(old('enabled', $setting->enabled))>
          </label>
          <label for="wa655-contact">
            <span><strong>Kartu kontak pengirim</strong><small>Sertakan kontak WhatsApp instansi saat peserta mendaftar.</small></span>
            <input type="checkbox" role="switch" id="wa655-contact" name="send_contact_card" value="1" @checked(old('send_contact_card', $contactEnabled))>
          </label>
        </div>
        <div class="wc854-save"><span id="wc854-dirty" role="status" hidden>Perubahan belum disimpan.</span><button type="submit" class="wa41-button wa41-primary">Simpan Pengaturan</button></div>
      </div>
    </div>
  </section>

  <section id="wa43-panel-notifikasi" class="panel wa41-card wa43-panel" role="tabpanel" aria-labelledby="wa43-tab-notifikasi" data-panel="notifikasi" hidden>
    <div class="wa43-panel-head"><div><h2>Notifikasi Otomatis</h2><p>Atur pesan dan status pengiriman.</p></div><span class="wa42-count">{{ count(\App\Services\WhatsAppNotificationCatalog::defaults()) }} pesan</span></div>
    <div class="wa43-filter">
      <label for="wa43-category">Kategori</label>
      <select id="wa43-category">
        @foreach($catalogGroups as $groupTitle => $groupItems)
          @php $categoryName = ['Pendaftaran Magang / PKL'=>'Pendaftaran', 'Absensi & Laporan'=>'Absensi', 'Keamanan Akun'=>'Akun', 'Jadwal & Periode'=>'Jadwal']; @endphp
          <option value="group-{{ $loop->index }}">{{ $categoryName[$groupTitle] ?? $groupTitle }} ({{ count($groupItems) }})</option>
        @endforeach
      </select>
    </div>
    @php
      $shortLabels = [
        'pengajuan'=>'Pengajuan Masuk', 'diterima'=>'Pengajuan Disetujui', 'ditolak'=>'Pengajuan Ditolak',
        'revisi'=>'Perbaikan Pengajuan', 'absensi_dibuka'=>'Pembukaan Absensi Masuk', 'pengingat_masuk'=>'Pengingat Jam Masuk',
        'terlambat'=>'Keterlambatan Magang', 'lupa_absen'=>'Lupa Absen Masuk',
        'pulang_awal'=>'Pulang Sebelum Target', 'pengingat_pulang'=>'Pengingat Jam Pulang',
        'laporan_wajib'=>'Pengingat Laporan Harian', 'laporan_dibuka'=>'Pembukaan Laporan Kegiatan', 'reset_password'=>'Reset Kata Sandi',
        'password_diubah'=>'Kata Sandi Diubah', 'akun_nonaktif'=>'Akun Dinonaktifkan',
        'akun_aktif'=>'Akun Diaktifkan', 'periode_diubah'=>'Perubahan Periode',
        'periode_berakhir'=>'Pengingat Akhir Periode', 'jadwal_diubah'=>'Perubahan Jam Kerja',
        'sertifikat_diajukan'=>'Pengajuan Sertifikat', 'sertifikat_terbit'=>'Sertifikat Terbit', 'sertifikat_diperbarui'=>'Sertifikat Diperbarui'
      ];
    @endphp
    <div class="wa43-rules">
      @foreach($catalogGroups as $groupTitle => $groupItems)
        <div class="wa43-rule-group" data-group="group-{{ $loop->index }}" @if(!$loop->first) hidden @endif>
          @foreach($groupItems as $type => $label)
            @php
              $rule = $rules->get($type);
              $legacy = in_array($type,$legacyTypes,true);
              $field = $legacy ? 'template_'.$type : 'message_'.$type;
              $text = old($field, \App\Services\WhatsAppNotificationCatalog::currentMessage($type, $rule?->message ?: ($legacy ? $setting->{'template_'.$type} : null)));
              $enabledRule = old('rule_enabled_'.$type, $rule?->enabled ?? \App\Services\WhatsAppNotificationCatalog::defaultEnabled($type));
              $displayLabel = $shortLabels[$type] ?? $label;
            @endphp
            <div class="wa43-rule" data-type="{{ $type }}" data-label="{{ $displayLabel }}" data-field="{{ $field }}" data-timed="{{ isset($timeTypes[$type]) ? '1' : '0' }}">
              <div class="wa43-rule-label"><strong>{{ $displayLabel }}</strong><span class="wa43-rule-state">{{ $enabledRule ? 'Aktif' : 'Nonaktif' }}</span></div>
              <div class="wa43-rule-controls">
                <label class="wa43-mini-switch" aria-label="Aktifkan {{ $displayLabel }}">
                  <input type="checkbox" name="rule_enabled_{{ $type }}" value="1" @checked($enabledRule)>
                  <span aria-hidden="true"></span>
                </label>
                <button type="button" class="wa43-edit" data-edit="{{ $type }}">Edit</button>
              </div>
              @if($groupTitle === 'Absensi & Laporan')<textarea class="wa43-standard-message" hidden disabled>{{ \App\Services\WhatsAppNotificationCatalog::defaults()[$type] }}</textarea>@endif
              <textarea class="wa43-stored-message" name="{{ $field }}" id="wa43-msg-{{ $type }}" hidden>{{ $text }}</textarea>
              @if(isset($timeTypes[$type]))
                <input type="hidden" class="wa43-stored-time" name="send_time_{{ $type }}" value="{{ old('send_time_'.$type, substr((string)($rule?->send_time ?: $timeTypes[$type]),0,5)) }}">
              @endif
            </div>
          @endforeach
        </div>
      @endforeach
    </div>
    <div class="wa43-actions wa43-actions-bottom"><button type="submit" class="wa41-button wa41-primary">Simpan Pengaturan</button></div>
  </section>
</form>

<section id="wa43-panel-manual" class="wa43-panel" role="tabpanel" aria-labelledby="wa43-tab-manual" data-panel="manual" hidden>
  <div class="wm854" id="wm854" data-source="{{ route('admin.whatsapp.recipients') }}">
    <section class="panel wm854-directory">
      <div class="wm854-head">
        <h2>Pilih penerima</h2>
        <button id="wm-reset" type="button" class="wm854-link" disabled>Atur ulang</button>
      </div>
      <div class="wm854-search">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.7"/><path d="m16 16 5 5"/></svg>
        <input id="wm-search" type="search" aria-label="Cari peserta berdasarkan nama, NIM, NISN atau instansi" placeholder="Cari nama, NIM/NISN, atau instansi" maxlength="100" autocomplete="off">
      </div>
      <div class="wm854-filters">
        <label for="wm-type">Jenis kegiatan
          <select id="wm-type"><option value="">Semua kegiatan</option><option value="Magang">Magang</option><option value="PKL">PKL</option></select>
        </label>
        <label for="wm-status">Status peserta
          <select id="wm-status"><option value="">Semua status</option><option value="berlangsung">Berlangsung</option><option value="belum_mulai">Belum mulai</option><option value="selesai">Selesai</option><option value="menunggu">Menunggu verifikasi</option><option value="revisi">Perlu revisi</option><option value="ditolak">Ditolak</option></select>
        </label>
      </div>
      <div class="wm854-listhead">
        <span id="wm-count" role="status" aria-live="polite">Memuat penerima…</span>
        <button type="button" class="wm854-link" id="wm-write" hidden>Tulis pesan ↓</button>
        <button type="button" class="wm854-link" id="wm-retry" hidden>Coba lagi</button>
      </div>
      <div id="wm-list" role="radiogroup" aria-label="Daftar penerima" aria-busy="true"></div>
      <nav id="wm-pager" aria-label="Halaman penerima" hidden>
        <button type="button" class="wm-page" id="wm-prev" aria-label="Halaman sebelumnya">Sebelumnya</button>
        <span id="wm-page"></span>
        <button type="button" class="wm-page" id="wm-next" aria-label="Halaman berikutnya">Berikutnya</button>
      </nav>
      <noscript>Aktifkan JavaScript untuk mencari penerima.</noscript>
    </section>
    <section class="panel wm854-compose">
      <div class="wm854-head"><h2>Kirim pesan</h2><a class="wm854-link" href="{{ route('admin.aktivitas', ['tab'=>'whatsapp']) }}">Riwayat pengiriman <span aria-hidden="true">→</span></a></div>
      <form id="wm-form" method="POST" action="{{ route('admin.whatsapp.manual') }}" autocomplete="off">
        @csrf
        <input type="hidden" name="pengajuan_id" id="wa43-recipient" value="">
        <input type="hidden" name="recipient_proof" id="wm-proof" value="">
        <div class="wm854-label">Penerima</div>
        <div id="wm-recipient" aria-live="polite">
          <div id="wm-empty">
            <svg width="20" height="20" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" fill="none" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/></svg>
            Pilih satu peserta dari daftar.
          </div>
          <div id="wm-selected" hidden><div><strong id="wm-name"></strong><span id="wm-details"></span><span id="wm-destination"></span></div>
            <button type="button" class="wm854-link" id="wm-change">Ganti</button>
          </div>
        </div>
        <div class="wm854-msghead"><label class="wm854-label" for="wa43-manual-message">Pesan</label><span id="wm-count-text">0 / 1.000</span></div>
        <textarea id="wa43-manual-message" name="pesan" rows="7" maxlength="1000" minlength="3" required placeholder="Tulis pesan untuk peserta…">{{ is_string(old('pesan')) ? old('pesan') : '' }}</textarea>
        <label class="wm854-agree"><input id="wm-confirm" type="checkbox" name="konfirmasi" value="1" required disabled><span>Saya sudah memeriksa penerima dan isi pesan.</span></label>
        <button id="wm-send" type="submit" class="wa41-button wa41-primary" disabled>
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="m21 3-7 18-4-8-8-4zM10 13 21 3"/></svg>
          <span>Kirim Pesan</span>
        </button>
      </form>
    </section>
  </div>
</section>

<dialog id="wa655-profile" class="wa43-dialog wa655-dialog" aria-labelledby="wa655-title">
  <div class="wa43-modal-header"><h2 id="wa655-title">Edit Profil WhatsApp</h2><button type="button" class="wa43-icon-close" id="wa655-close" aria-label="Tutup">×</button></div>
  <form method="POST" enctype="multipart/form-data" action="{{ route('admin.whatsapp.profile.update') }}">
    @csrf
    <input type="hidden" name="profile_number" value="{{ $setting->sender_number }}">
    <div class="wa43-modal-body wa655-body">
      <div class="wa41-field"><label for="wa655-name">Nama Profil</label><input type="text" id="wa655-name" name="profile_name" value="{{ old('profile_name', $setting->display_name ?: $profileName) }}" required minlength="3" maxlength="90"></div>
      <div class="wa41-field"><label for="wa655-photo">Foto Profil (opsional)</label><input id="wa655-photo" name="profile_photo" type="file" accept="image/jpeg,image/png"><small class="wa655-muted">JPG / PNG, maksimal 2 MB</small></div>
      <label class="wa41-confirm"><input type="checkbox" name="profile_confirm" value="1" required> Ubah profil akun WhatsApp yang terhubung.</label>
      <p class="wa655-muted">Perubahan berlaku juga pada WhatsApp di HP.</p>
    </div>
    <div class="wa43-modal-footer"><button type="button" id="wa655-cancel" class="wa41-button wa41-secondary">Batal</button><button type="submit" class="wa41-button wa41-primary">Simpan Profil</button></div>
  </form>
</dialog>
<dialog id="wa654-pair" class="wa43-dialog wa654-dialog" aria-labelledby="wa654-title" data-start="{{ route('admin.whatsapp.pair.begin') }}" data-status="{{ route('admin.whatsapp.pair.status') }}" data-return="{{ route('admin.whatsapp', ['tab'=>'koneksi']) }}" data-current="{{ $pendingNumber ?? $setting->sender_number }}">
  <div class="wa43-modal-header"><h2 id="wa654-title">Hubungkan WhatsApp</h2><button type="button" class="wa43-icon-close" id="wa654-close" aria-label="Tutup">×</button></div>
  <div class="wa43-modal-body">
    <div class="wa41-field" id="wa838-number-field" hidden><label for="wa654-number">Nomor WhatsApp</label><input id="wa654-number" type="tel" inputmode="tel" maxlength="35" placeholder="08xxxxxxxxxx" autocomplete="off"></div>
    <p class="wa654-note">Pilih metode penautan. Jika WhatsApp menolak permintaan di ponsel, hentikan percobaan dan coba lagi nanti.</p>
    <fieldset class="wa6845-method"><legend>Metode penautan</legend>
      <label><input type="radio" name="wa6845-method" value="qr" checked><span><strong>Kode QR</strong><small>Pindai dari perangkat lain</small></span></label>
      <label><input type="radio" name="wa6845-method" value="code"><span><strong>Kode penautan</strong><small>Gunakan satu ponsel</small></span></label>
    </fieldset>
    <div id="wa6845-codewrap" class="wa6845-codewrap" hidden>
      <p class="wa6845-caption">Kode penautan sementara</p>
      <output id="wa6845-code" aria-live="polite" hidden></output>
      <button type="button" id="wa6845-request" class="wa41-button wa41-secondary">Minta Kode</button>
      <ol><li>Buka WhatsApp pada nomor yang dimasukkan.</li><li>Pilih Perangkat Tertaut, lalu Tautkan Perangkat.</li><li>Pilih tautkan dengan nomor telepon jika tersedia, lalu masukkan kode.</li></ol>
      <p class="wa654-note">Jangan bagikan kode. Jika tidak tersedia, gunakan metode QR.</p>
    </div>
    <div id="wa654-qrwrap" hidden><img id="wa654-qr" alt="Kode QR penautan WhatsApp" width="240" height="240"><p>WhatsApp → Perangkat Tertaut → Tautkan Perangkat</p></div>
    <button type="button" id="wa6845-switch" class="wa41-button wa41-secondary" hidden>Hentikan Penautan</button>
    <p id="wa654-status" role="status" aria-live="polite" hidden></p>
  </div>
  <div class="wa43-modal-footer"><button type="button" id="wa654-cancel" class="wa41-button wa41-secondary">Tutup</button><button type="button" id="wa654-start" class="wa41-button wa41-primary">Hubungkan WhatsApp</button></div>
</dialog>
<dialog id="wa43-editor" class="wa43-dialog" aria-labelledby="wa43-editor-title">
  <div class="wa43-modal-header"><h2 id="wa43-editor-title">Edit Pesan</h2><button class="wa43-icon-close" id="wa43-editor-close" autofocus type="button" aria-label="Tutup">×</button></div>
  <div class="wa43-modal-body">
    <div class="wa41-field wa43-modal-time" id="wa43-time-wrap" hidden><label for="wa43-editor-time">Waktu Kirim (WIB)</label><input type="time" id="wa43-editor-time"></div>
    <div class="wa43-editor-grid"><div class="wa43-editor-input"><div class="wa41-field"><div class="wa43-editor-label"><label for="wa43-editor-text">Isi Pesan</label><button type="button" id="wa43-standard" class="wa43-edit" hidden>Gunakan Pesan Standar</button></div><textarea id="wa43-editor-text" rows="5" maxlength="2000" placeholder="Tulis pesan otomatis..."></textarea></div>
    <details class="wa43-insert"><summary>Sisipkan informasi</summary>
      <div class="wa43-tokens"><button type="button" data-token="nama" hidden>Nama peserta</button><button type="button" data-token="jenis" hidden>Jenis kegiatan</button><button type="button" data-token="nama_bot" hidden>Nama pengirim</button><button type="button" data-token="tanggal" hidden>Tanggal</button><button type="button" data-token="nim" hidden>NIM/NIS</button><button type="button" data-token="status" hidden>Status</button><button type="button" data-token="tanggal_mulai" hidden>Tanggal mulai</button><button type="button" data-token="tanggal_selesai" hidden>Tanggal selesai</button><button type="button" data-token="catatan" hidden>Catatan admin</button><button type="button" data-token="tautan_aktivasi" hidden>Tautan aktivasi</button><button type="button" data-token="jam_laporan" hidden>Jam laporan</button><button type="button" data-token="jam_masuk" hidden>Jam masuk</button><button type="button" data-token="jam_pulang" hidden>Jam pulang / target</button><button type="button" data-token="jadwal_pulang" hidden>Jadwal pulang</button><button type="button" data-token="jam_pulang_aktual" hidden>Jam pulang aktual</button><button type="button" data-token="jam_masuk_aktual" hidden>Jam masuk aktual</button><button type="button" data-token="menit_terlambat" hidden>Menit terlambat</button><button type="button" data-token="batas_masuk" hidden>Batas masuk</button><button type="button" data-token="menit_kurang" hidden>Sisa waktu</button><button type="button" data-token="menit_tersisa" hidden>Sisa waktu</button><button type="button" data-token="jenis_izin" hidden>Jenis izin</button><button type="button" data-token="tanggal_berlaku" hidden>Tanggal berlaku</button></div>
    </details>
    </div><div class="wa43-editor-output"><div class="wa43-preview-title">Pratinjau Pesan</div><div id="wa43-editor-preview" class="wa43-preview" aria-live="polite"></div></div></div>
    <p id="wa43-editor-error" class="wa43-editor-error" role="alert" hidden>Isi pesan tidak boleh kosong dan maksimal 2.000 karakter.</p>
  </div>
  <div class="wa43-modal-footer"><button type="button" id="wa43-editor-cancel" class="wa41-button wa41-secondary">Batal</button><button type="button" id="wa43-editor-save" class="wa41-button wa41-primary">Simpan Pesan</button></div>
</dialog>

<script>
(function(){
  'use strict';
  const tabs=[...document.querySelectorAll('.wa43-tabs [data-tab]')];
  const panels=[...document.querySelectorAll('.wa43-panel[data-panel]')];
  const settings=document.getElementById('wa43-settings');
  const category=document.getElementById('wa43-category');
  const groups=[...document.querySelectorAll('.wa43-rule-group')];
  const dialog=document.getElementById('wa43-editor');
  const editorText=document.getElementById('wa43-editor-text');
  const editorTime=document.getElementById('wa43-editor-time');
  const timeWrap=document.getElementById('wa43-time-wrap');
  const preview=document.getElementById('wa43-editor-preview');
  const error=document.getElementById('wa43-editor-error');
  let current=null;
  const profileDialog=document.getElementById('wa655-profile');
  document.getElementById('wa655-open').addEventListener('click',()=>{document.getElementById('wa655-name').value=document.getElementById('wa43-name').value;profileDialog.showModal();});
  ['wa655-close','wa655-cancel'].forEach(id=>document.getElementById(id).addEventListener('click',()=>profileDialog.close()));
  const examples={"jam_laporan":"[Jam laporan]","nama":"[Nama peserta]","nim":"[NIM/NISN]","status":"[Status pengajuan]","jenis":"[Jenis kegiatan]","jam_masuk":"[Jam masuk]","jam_pulang":"[Target pulang]","jadwal_pulang":"[Jadwal pulang]","jam_pulang_aktual":"[Jam pulang aktual]","menit_terlambat":"[Durasi keterlambatan]","batas_masuk":"[Batas masuk]","menit_kurang":"[Durasi kekurangan]","menit_tersisa":"[Sisa waktu]","tanggal":"[Tanggal kegiatan]","tanggal_mulai":"[Tanggal mulai]","tanggal_selesai":"[Tanggal selesai]","tanggal_berlaku":"[Tanggal berlaku]","jenis_izin":"[Jenis izin]","catatan":"[Catatan admin]","jam_masuk_aktual":"[Jam masuk aktual]","tautan_aktivasi":"[Tautan aktivasi]","nama_bot":"SIMPKL KPU Provinsi Banten"};
  function activateTab(name,focus){
    if(!tabs.some(t=>t.dataset.tab===name)) name='koneksi';
    for(const t of tabs){const selected=t.dataset.tab===name;t.setAttribute('aria-selected',String(selected));t.tabIndex=selected?0:-1;if(focus&&selected)t.focus();}
    for(const p of panels)p.hidden=p.dataset.panel!==name;
    try{
      sessionStorage.setItem('simpkl-wa-tab',name);
      const uri=new URL(window.location.href);
      uri.searchParams.set('tab',name);
      history.replaceState(history.state,'',uri);
    }catch(_e){}
  }
  const query=new URLSearchParams(location.search);
  const requested=query.get('tab');
  let last='koneksi';try{last=sessionStorage.getItem('simpkl-wa-tab')||'koneksi'}catch(_e){}
  @if($errors->has('recipient_proof') || $errors->has('pesan') || $errors->has('pengajuan_id') || $errors->has('konfirmasi'))
    last='manual';
  @elseif($errors->has('display_name') || $errors->has('sender_session') || $errors->has('enabled') || $errors->has('send_contact_card') || $errors->has('profile_name') || $errors->has('profile_number') || $errors->has('profile_photo') || $errors->has('profile_confirm'))
    last='koneksi';
  @elseif($errors->any())
    last='notifikasi';
  @endif
  activateTab(@json($errors->any()) ? last : (requested||last),false);
  tabs.forEach((t,i)=>{t.addEventListener('click',()=>activateTab(t.dataset.tab,false));t.addEventListener('keydown',e=>{
    let next=null;if(e.key==='ArrowRight') next=tabs[(i+1)%tabs.length];
    if(e.key==='ArrowLeft') next=tabs[(i+tabs.length-1)%tabs.length];
    if(e.key==='Home') next=tabs[0];if(e.key==='End') next=tabs[tabs.length-1];
    if(next){e.preventDefault();activateTab(next.dataset.tab,true)}
  })});
  function filterGroup(){groups.forEach(g=>g.hidden=g.dataset.group!==category.value);try{sessionStorage.setItem('simpkl-wa-category',category.value)}catch(_e){}}
  let remembered='';try{remembered=sessionStorage.getItem('simpkl-wa-category')||''}catch(_e){}
  if([...category.options].some(o=>o.value===remembered))category.value=remembered;
  filterGroup();category.addEventListener('change',filterGroup);
  document.querySelectorAll('.wa43-rule input[type=checkbox]').forEach(input=>{
    const row=input.closest('.wa43-rule');const state=row.querySelector('.wa43-rule-state');
    input.addEventListener('change',()=>{state.textContent=input.checked?'Aktif':'Nonaktif';state.classList.toggle('is-on',input.checked)});
    state.classList.toggle('is-on',input.checked);
  });
  const common=['nama','jenis','nama_bot','tanggal','tanggal_mulai','tanggal_selesai'];
  const appFields=['nama','jenis','nama_bot','nim','status','catatan','tanggal_mulai','tanggal_selesai'];
  const lateFields=['nama','jenis','nama_bot','menit_terlambat','jam_pulang','jam_masuk_aktual','jadwal_pulang'];
  const special={laporan_dibuka:['jam_laporan'],pengajuan:appFields,diterima:[...appFields,'tautan_aktivasi'],ditolak:appFields,revisi:appFields,terlambat:lateFields,pengingat_masuk:['jam_masuk','jam_pulang'],lupa_absen:['batas_masuk','jadwal_pulang','jam_pulang'],pulang_awal:['jam_pulang_aktual','jam_pulang','menit_kurang'],pengingat_pulang:['jam_pulang','menit_tersisa'],izin_disetujui:['jenis_izin','catatan'],izin_ditolak:['jenis_izin','catatan'],jadwal_diubah:['jam_masuk','jam_pulang','tanggal_berlaku']};
  function fields(type){return ['pengajuan','diterima','ditolak','revisi','terlambat'].includes(type)?special[type]:[...common,...(special[type]||[])];}
  function showPreview(){
    const name=document.getElementById('wa43-name').value.trim()||examples.nama_bot;
    let value=editorText.value.replace(/\{\{([a-z_]+)\}\}/g,(all,key)=>key==='nama_bot'?name:(examples[key]||all)).trim();
    const first=value.split('\n')[0].replace(/^[ *_]+|[ *_]+$/g,'');
    const last=value.split('\n').pop().replace(/^[ *_]+|[ *_]+$/g,'');
    const signedOpening=current?.dataset.type==='absensi_dibuka'&&last.toLowerCase()===name.toLowerCase();
    if(value&&!signedOpening&&first.toLowerCase()!==name.toLowerCase())value=name+'\n\n'+value;
    preview.replaceChildren();
    for(const part of value.split(/(\*[^*\n]+\*)/g)){
      if(/^\*[^*\n]+\*$/.test(part)){const strong=document.createElement('strong');strong.textContent=part.slice(1,-1);preview.append(strong);}
      else preview.append(document.createTextNode(part));
    }
  }
  function openEditor(row){
    current=row;error.hidden=true;
    const allowed=fields(row.dataset.type);
    document.querySelectorAll('.wa43-tokens [data-token]').forEach(btn=>btn.hidden=!allowed.includes(btn.dataset.token));
    const stored=row.querySelector('.wa43-stored-message');const storedTime=row.querySelector('.wa43-stored-time');
    editorText.value=stored.value;timeWrap.hidden=!storedTime;
    document.getElementById('wa43-standard').hidden=!row.querySelector('.wa43-standard-message');
    editorTime.value=storedTime?storedTime.value:'';
    document.getElementById('wa43-editor-title').textContent=row.dataset.label;
    showPreview();dialog.showModal();dialog.querySelector('.wa43-modal-body').scrollTop=0;
    if(window.matchMedia('(pointer: fine) and (min-width: 761px)').matches)editorText.focus({preventScroll:true});
  }
  document.querySelectorAll('[data-edit]').forEach(btn=>btn.addEventListener('click',()=>openEditor(btn.closest('.wa43-rule'))));
  editorText.addEventListener('input',showPreview);
  document.getElementById('wa43-standard').addEventListener('click',()=>{
    const standard=current?.querySelector('.wa43-standard-message');
    if(!standard)return;
    editorText.value=standard.value;showPreview();editorText.focus();
  });
  document.querySelectorAll('.wa43-tokens [data-token]').forEach(btn=>btn.addEventListener('click',()=>{
    const token=String.fromCharCode(123,123)+btn.dataset.token+String.fromCharCode(125,125);const start=editorText.selectionStart,end=editorText.selectionEnd;
    editorText.value=editorText.value.slice(0,start)+token+editorText.value.slice(end);
    editorText.focus();editorText.setSelectionRange(start+token.length,start+token.length);showPreview();
  }));
  function closeEditor(){dialog.close();current=null;error.hidden=true;}
  document.getElementById('wa43-editor-close').addEventListener('click',closeEditor);
  document.getElementById('wa43-editor-cancel').addEventListener('click',closeEditor);
  dialog.addEventListener('click',e=>{if(e.target===dialog)closeEditor()});
  dialog.addEventListener('close',()=>{current=null;error.hidden=true});
  document.getElementById('wa43-editor-save').addEventListener('click',()=>{
    if(!current)return;
    if(!editorText.value.trim() || editorText.value.length>2000 || (!timeWrap.hidden&&!/^\d{2}:\d{2}$/.test(editorTime.value))){
      error.textContent='Periksa isi pesan dan waktu pengiriman.';error.hidden=false;editorText.focus();return;
    }
    const allowed=fields(current.dataset.type);
    const invalid=[...editorText.value.matchAll(/\{\{([a-z_]+)\}\}/gi)].some(m=>!allowed.includes(m[1]));
    if(invalid){error.textContent='Ada informasi yang tidak tersedia untuk jenis pesan ini.';error.hidden=false;editorText.focus();return;}
    current.querySelector('.wa43-stored-message').value=editorText.value;
    const storedTime=current.querySelector('.wa43-stored-time');if(storedTime)storedTime.value=editorTime.value;
    closeEditor();activateTab('notifikasi',false);
    settings.requestSubmit();
  });
})();
</script>

<script src="{{ asset('js/simpkl-wa-pair-v654.js') }}?v=8.3.9" defer></script>
<script src="{{ asset('js/simpkl-wa-connection-v6843.js') }}?v=8.5.4" defer></script>
<script>
(()=>{
  const dialog=document.getElementById('wa6523-disconnect');
  document.getElementById('wa6523-open')?.addEventListener('click',()=>dialog.showModal());
  document.getElementById('wa6523-cancel')?.addEventListener('click',()=>dialog.close());
  const cancel=document.getElementById('wa710-cancel-dialog');
  document.getElementById('wa710-cancel-open')?.addEventListener('click',()=>cancel.showModal());
  document.getElementById('wa710-cancel-close')?.addEventListener('click',()=>cancel.close());
})();
</script>
@endsection

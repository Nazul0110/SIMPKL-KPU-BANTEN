@php
    $identityUrl = route('admin.peserta.detail',['peserta'=>$peserta,'tab'=>'identitas']);
    $editIdentity = request()->query('edit') === 'identitas';
    $editContact = request()->query('edit') === 'kontak';
@endphp
<div class="pi721-workspace{{ $editIdentity || $editContact ? ' pi721-editing' : '' }}">
  <section class="panel p20-section pi721-panel" id="identitas-peserta">
    <div class="panel-head pi721-head"><h2>Identitas Peserta</h2>
      @unless($editIdentity)<a class="btn btn-outline btn-small" href="{{ $identityUrl }}&amp;edit=identitas#identitas-peserta">Ubah Identitas</a>@endunless
    </div>
    @if($editIdentity)
      <form method="post" action="{{ route('admin.peserta.identitas',$peserta) }}" class="pi721-form">
        @csrf @method('PATCH')
        <input type="hidden" name="identity_version" value="{{ old('identity_version',\App\Http\Controllers\AdminParticipantIdentityController::version($peserta,$p)) }}">
        @error('identity_version')<p class="pi721-error" role="alert">{{ $message }}</p>@enderror
        <div class="pi721-fields">
          <div class="field pi721-wide"><label for="pi721-name">Nama lengkap</label><input id="pi721-name" name="nama" value="{{ old('nama',$p->nama) }}" maxlength="180" required>@error('nama')<small class="pi721-error">{{ $message }}</small>@enderror</div>
          <div class="field"><label for="pi721-school">Asal instansi</label><input id="pi721-school" name="instansi_pendidikan" value="{{ old('instansi_pendidikan',$p->instansi_pendidikan) }}" maxlength="180" required>@error('instansi_pendidikan')<small class="pi721-error">{{ $message }}</small>@enderror</div>
          <div class="field"><label for="pi721-major">Program studi / jurusan</label><input id="pi721-major" name="jurusan" value="{{ old('jurusan',$p->jurusan) }}" maxlength="180" required>@error('jurusan')<small class="pi721-error">{{ $message }}</small>@enderror</div>
        </div>
        <p class="pi721-note">NIM/NISN, jenis kegiatan, dan akun login tidak berubah. Sertifikat yang telah terbit tidak diperbarui otomatis.</p>
        <label class="check-consent"><input type="checkbox" name="identity_verified" value="1" required><span>Saya telah memeriksa identitas dengan peserta.</span></label>
        @error('identity_verified')<small class="pi721-error">{{ $message }}</small>@enderror
        <div class="pi721-actions"><a class="btn btn-outline" href="{{ $identityUrl }}#identitas-peserta">Batal</a><button class="btn btn-red" type="submit">Simpan Identitas</button></div>
      </form>
    @else
      <dl class="pi721-data">
        <div class="pi721-wide"><dt>Nama lengkap</dt><dd>{{ $p->nama ?: '—' }}</dd></div>
        <div><dt>NIM/NISN</dt><dd>{{ $p->nis_nim ?: '—' }}</dd></div>
        <div><dt>Jenis kegiatan</dt><dd>{{ $p->jenis ?: '—' }}</dd></div>
        <div><dt>Asal instansi</dt><dd>{{ $p->instansi_pendidikan ?: '—' }}</dd></div>
        <div><dt>Program studi / jurusan</dt><dd>{{ $p->jurusan ?: '—' }}</dd></div>
      </dl>
    @endif
  </section>
  <section class="panel p20-section pi721-panel" id="kontak-peserta">
    <div class="panel-head pi721-head"><h2>Kontak WhatsApp</h2>
      @unless($editContact)<a class="btn btn-outline btn-small" href="{{ $identityUrl }}&amp;edit=kontak#kontak-peserta">Ubah Kontak</a>@endunless
    </div>
    @if($editContact)
      <form method="post" action="{{ route('admin.peserta.kontak',$peserta) }}" class="pi721-form">
        @csrf @method('PATCH')
        <input type="hidden" name="contact_version" value="{{ old('contact_version',\App\Support\ParticipantContacts::version($p->whatsapp,$p->whatsapp_alternatif)) }}">
        @error('contact_version')<p class="pi721-error" role="alert">{{ $message }}</p>@enderror
        <div class="pi721-fields">
          <div class="field"><label for="contact-primary">Nomor utama</label><input id="contact-primary" name="whatsapp" value="{{ old('whatsapp',$p->whatsapp) }}" maxlength="25" inputmode="tel" autocomplete="off" required>@error('whatsapp')<small class="pi721-error">{{ $message }}</small>@enderror</div>
          <div class="field"><label for="contact-alternate">Nomor alternatif (opsional)</label><input id="contact-alternate" name="whatsapp_alternatif" value="{{ old('whatsapp_alternatif',$p->whatsapp_alternatif) }}" maxlength="25" inputmode="tel" autocomplete="off" placeholder="08… atau +62…">@error('whatsapp_alternatif')<small class="pi721-error">{{ $message }}</small>@enderror</div>
        </div>
        <p class="pi721-note">Notifikasi hanya dikirim ke nomor utama. Kosongkan nomor alternatif jika tidak digunakan. Jadikan Nomor Utama akan menukar kedua nomor yang diisi.</p>
        <label class="check-consent"><input type="checkbox" name="verified" value="1" required><span>Saya telah memverifikasi kepemilikan nomor dengan peserta.</span></label>
        @error('verified')<small class="pi721-error">{{ $message }}</small>@enderror
        <div class="pi721-actions"><a class="btn btn-outline" href="{{ $identityUrl }}#kontak-peserta">Batal</a><button class="btn btn-red" type="submit" name="contact_action" value="save">Simpan Kontak</button><button class="btn btn-outline" type="submit" name="contact_action" value="promote">Jadikan Nomor Alternatif sebagai Utama</button></div>
        @error('contact_action')<small class="pi721-error">{{ $message }}</small>@enderror
      </form>
    @else
      <div class="pi721-contact"><div><span>Nomor utama</span><strong>{{ $p->whatsapp ?: '—' }}</strong><small>Tujuan notifikasi otomatis.</small></div><span class="p20-pill p20-green">Utama</span></div>
      <div class="pi721-contact"><div><span>Nomor alternatif</span><strong>{{ $p->whatsapp_alternatif ?: 'Belum ditambahkan' }}</strong></div>
        @if($p->whatsapp_alternatif)<a class="btn btn-outline btn-small" href="{{ $identityUrl }}&amp;edit=kontak#kontak-peserta">Jadikan Nomor Utama</a>@endif
      </div>
    @endif
  </section>
</div>

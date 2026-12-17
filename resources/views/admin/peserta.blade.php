@extends('layouts.dashboard')
@section('title','Data Peserta')
@push('simpkl_page_css')
<link rel="stylesheet" href="{{ asset('css/simpkl-peserta-v6520.css').'?v=65201' }}">
@endpush
@section('content')
<div class="page-heading">
  <div><h1>Data Peserta</h1></div>
  <a class="btn btn-primary" href="{{ route('admin.peserta.tambah') }}">+ Tambah Peserta</a>
</div>

                                  
<style>

.pc7201-person-text{display:flex;flex-direction:column;align-items:flex-start;min-width:0;gap:2px}
.pc7201-person-text strong{overflow-wrap:anywhere}
.dashboard-body .main-content .pc7201-contact-link{display:inline-flex;align-items:center;min-height:22px;color:#861f30;font-size:12px;font-weight:650;text-decoration:underline;text-underline-offset:2px;line-height:1.3;max-width:100%}
.dashboard-body .main-content .pc7201-contact-link:hover{color:#5e1420}
.dashboard-body .main-content .pc7201-contact-link:focus-visible{outline:2px solid #861f30;outline-offset:2px;border-radius:3px}
@media(max-width:767px){.dashboard-body .main-content .pc7201-contact-link{min-height:32px}}
.v53-tabs{display:flex;gap:24px;align-items:center;flex-wrap:wrap;border-bottom:1px solid #e2e8ef;margin:0 0 18px}
.v53-tabs a{position:relative;display:inline-flex;align-items:center;gap:9px;padding:12px 2px 14px;font-size:13px;font-weight:750;color:#627189;text-decoration:none;border-bottom:3px solid transparent;margin-bottom:-1px;transition:color .16s}
.v53-tabs a:hover{color:#951f34}
.v53-tabs a[aria-current=page]{color:#951f34;border-bottom-color:#951f34}
.v53-count{display:inline-flex;align-items:center;justify-content:center;min-width:23px;min-height:22px;padding:2px 6px;border-radius:7px;background:#eef1f6;color:#45546c;font-size:11px;font-weight:800}
.v53-tabs a[aria-current=page] .v53-count{background:#f6e9ec;color:#951f34}
.v53-panel{margin-bottom:16px;overflow:hidden}
.v53-panel-title{display:flex;align-items:center;padding-bottom:12px!important}
.v53-panel-title h2{margin:0;font-size:15px!important;font-weight:750;display:flex;align-items:center;gap:9px}
.v53-group-count{min-width:24px;height:23px;display:inline-flex;align-items:center;justify-content:center;padding:2px 7px;background:#f2f4f7;border-radius:7px;color:#69798d;font-size:11px;font-weight:750}
.v53-table{width:100%;border-collapse:collapse}
.v53-table thead th{background:#f5f7fa!important;color:#62758e!important;text-transform:none!important;font-size:11px!important;font-weight:750!important;white-space:nowrap}
.v53-table td{font-size:12px!important;color:#45556c;vertical-align:middle!important}
.v53-table td:first-child{min-width:160px;color:#193354}
.v53-table td:nth-child(3){max-width:240px}
.v53-period{white-space:nowrap;font-variant-numeric:tabular-nums;font-size:11px!important}
.v53-period-sep{color:#a4afbd}
.v53-state{display:inline-flex;align-items:center;padding:6px 9px;border-radius:7px;font-size:11px;font-weight:750;white-space:nowrap}
.v53-state-active{background:#e5f6ec;color:#087b42}
.v53-state-pending{background:#fff2d9;color:#986100}
.v53-state-done{background:#edf0f4;color:#5d6878}
.v53-action-col,.v53-action-cell{text-align:right!important}
.v53-reset{white-space:nowrap;font-size:11px!important;padding:7px 10px!important;border-radius:8px!important}
.v53-dash{color:#b4bdc9}
.v53-empty{text-align:center;padding:12px 10px!important;color:#69798d!important}
.v53-audit{margin:18px 0 0;max-width:100%}
.v53-audit summary{cursor:pointer;color:#69778a;font-size:12px;font-weight:650;padding:8px 0;user-select:none}
.v53-audit[open] summary{margin-bottom:10px}
.v53-audit .panel{margin:0}
@media(max-width:800px){.v53-table-wrap{overflow-x:auto}.v53-table{min-width:740px}.v53-tabs{gap:20px}}
</style>
<div class="p20-stats">
  @foreach(['Total Peserta'=>$jumlahAktif+$jumlahSelesai,'Peserta Aktif'=>$jumlahAktif,'Peserta Selesai'=>$jumlahSelesai] as $label=>$count)
    <div class="panel p20-stat"><span>{{ $label }}</span><strong>{{ $count }}</strong></div>
  @endforeach
</div>
<nav class="v53-tabs" aria-label="Filter status peserta">
  <a href="{{ route('admin.peserta', array_merge($filters,['status'=>'aktif'])) }}" aria-current="{{ $statusPeserta === 'aktif' ? 'page' : 'false' }}">Peserta Aktif <span class="v53-count">{{ $jumlahAktif }}</span></a>
  <a href="{{ route('admin.peserta', array_merge($filters,['status'=>'selesai'])) }}" aria-current="{{ $statusPeserta === 'selesai' ? 'page' : 'false' }}">Peserta Selesai <span class="v53-count">{{ $jumlahSelesai }}</span></a>
</nav>
<form class="p20-filter" method="get" action="{{ route('admin.peserta') }}">
  <input type="hidden" name="status" value="{{ $statusPeserta }}">
  <input type="search" name="cari" aria-label="Cari peserta" placeholder="Cari nama, NIM/NISN, atau instansi" maxlength="100" value="{{ $filters['cari'] }}">
  <select name="jenis" aria-label="Jenis kegiatan">
    @foreach(['semua'=>'Semua Kegiatan','Magang'=>'Magang','PKL'=>'PKL'] as $key=>$label)
      <option value="{{ $key }}" @selected($filters['jenis']===$key)>{{ $label }}</option>
    @endforeach
  </select>
  <select name="akun" aria-label="Status akun">
    @foreach(['semua'=>'Semua Akun','aktif'=>'Akun Aktif','nonaktif'=>'Akun Nonaktif'] as $key=>$label)
      <option value="{{ $key }}" @selected($filters['akun']===$key)>{{ $label }}</option>
    @endforeach
  </select>
  <button class="btn btn-primary btn-small" type="submit">Terapkan</button>
  <a class="btn btn-outline btn-small" href="{{ route('admin.peserta',['status'=>$statusPeserta]) }}">Reset</a>
  <a class="btn btn-outline btn-small p20-export" href="{{ route('admin.peserta.export',array_merge($filters,['format'=>'xlsx'])) }}">Unduh Excel</a>
</form>
@if($filters['jenis']!=='PKL')
<section class="panel v53-panel peserta-group-panel">
  <div class="panel-head v53-panel-title"><h2>Magang <span class="v53-group-count">{{ $magangList->total() }}</span></h2></div>
  <div class="table-wrap v53-table-wrap"><table class="v53-table" data-rl-table>
    <thead><tr><th>Peserta</th><th>NIM/NISN</th><th>Asal Instansi</th><th>Periode</th><th>Status</th><th class="v53-action-col">Tindakan</th></tr></thead>
    <tbody>
      @forelse($magangList as $u)
        <tr>
          <td><span class="v43-list-person"><span class="v43-list-avatar">@if($u->profile_photo_path)<img src="{{ route('profil.foto', $u) }}" alt="">@else<img src="{{ asset('images/avatar-user-v43.svg') }}" alt="">@endif</span><span class="pc7201-person-text"><strong>{{ $u->name }}</strong><a class="pc7201-contact-link" href="{{ route('admin.peserta.detail', ['peserta'=>$u,'tab'=>'identitas']) }}#kontak-peserta" aria-label="Kelola identitas dan kontak {{ $u->name }}">Identitas &amp; Kontak</a></span></span></td>
          <td class="mono">{{ $u->pengajuan?->nis_nim ?? '-' }}</td>
          <td>{{ $u->pengajuan?->instansi_pendidikan ?? '-' }}</td>
          <td class="v53-period">{{ $u->pengajuan?->tanggal_mulai?->format('d/m/Y') }} <span class="v53-period-sep">—</span> {{ $u->pengajuan?->tanggal_selesai?->format('d/m/Y') }}</td>
          <td>
            @if($statusPeserta === 'selesai')
              <span class="v53-state v53-state-done">Selesai</span><small class="v54-inactive-label">{{ $u->is_active ? 'Akun Aktif' : 'Akun Nonaktif' }}</small>
            @elseif(!$u->is_active)
              <span class="v53-state v53-state-pending">{{ $u->manual_deactivated_at ? 'Nonaktif' : 'Belum Aktivasi' }}</span>
            @else
              <span class="v53-state v53-state-active">Aktif</span>
            @endif
          </td>
          <td class="v53-action-cell">
            <div class="p20-actions {{ $statusPeserta === 'selesai' ? 'p20-actions-finished' : 'p20-actions-active' }}">
            @if($statusPeserta === 'selesai')
              <div class="v54-actions v55-actions v56-actions">
                @if($u->is_active)
                  <form method="post" action="{{ route('admin.peserta.nonaktifkan', $u) }}"
                    data-confirm="Nonaktifkan akun {{ $u->name }}? Peserta tidak dapat login sampai diaktifkan kembali. Data tetap tersimpan."
                    data-simpkl-dialog-title="Nonaktifkan Akun" data-simpkl-dialog-confirm="Nonaktifkan">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="v55-disable">Nonaktifkan</button>
                  </form>
                  <button type="button" class="v54-delete" data-v54-delete
                    data-v54-url="{{ route('admin.peserta.hapus', $u) }}"
                    data-v54-nis="{{ $u->pengajuan?->nis_nim }}"
                    data-v54-name="{{ $u->name }}" data-v54-state="{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}">Hapus</button>
                @elseif(!$u->manual_deactivated_at)
                  {{-- Akun nonaktif lama tetap dapat dikelola. --}}
                  @if($u->activated_at)
                    <form method="post" action="{{ route('admin.peserta.aktifkan', $u) }}"
                      data-confirm="Aktifkan kembali akun {{ $u->name }}? Peserta dapat login kembali."
                      data-simpkl-dialog-title="Aktifkan Kembali" data-simpkl-dialog-confirm="Aktifkan">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="v55-enable">Aktifkan Kembali</button>
                    </form>
                  @endif
                  <form method="post" action="{{ route('admin.peserta.nonaktifkan', $u) }}"
                    data-confirm="Konfirmasi akun {{ $u->name }} tetap nonaktif berdasarkan keputusan admin."
                    data-simpkl-dialog-title="Tetapkan Akun Nonaktif" data-simpkl-dialog-confirm="Tetapkan Nonaktif">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="v55-disable">Tetapkan Nonaktif</button>
                  </form>
                  <button type="button" class="v54-delete" data-v54-delete
                    data-v54-url="{{ route('admin.peserta.hapus', $u) }}"
                    data-v54-nis="{{ $u->pengajuan?->nis_nim }}"
                    data-v54-name="{{ $u->name }}" data-v54-state="{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}">Hapus</button>
                @else
                  @if($u->activated_at)
                    <form method="post" action="{{ route('admin.peserta.aktifkan', $u) }}"
                      data-confirm="Aktifkan kembali akun {{ $u->name }}? Peserta dapat login kembali."
                      data-simpkl-dialog-title="Aktifkan Kembali" data-simpkl-dialog-confirm="Aktifkan">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="v55-enable">Aktifkan Kembali</button>
                    </form>
                  @endif
                  <button type="button" class="v54-delete" data-v54-delete
                    data-v54-url="{{ route('admin.peserta.hapus', $u) }}"
                    data-v54-nis="{{ $u->pengajuan?->nis_nim }}"
                    data-v54-name="{{ $u->name }}" data-v54-state="{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}">Hapus</button>
                @endif
              </div>
            @elseif($statusPeserta === 'aktif')
              <div class="v58-row-actions">
                <button type="button" class="v58-link" data-v58-period
                  data-v58-name="{{ $u->name }}"
                  data-v58-start="{{ $u->pengajuan?->tanggal_mulai?->format('Y-m-d') }}"
                  data-v58-end="{{ $u->pengajuan?->tanggal_selesai?->format('Y-m-d') }}"
                  data-v58-period-url="{{ route('admin.peserta.periode', $u) }}">Ubah Periode</button>
                <button type="button" class="v58-link" data-v58-account
                  data-v58-name="{{ $u->name }}" data-v58-nis="{{ $u->pengajuan?->nis_nim }}"
                  data-v58-active="{{ $u->is_active ? '1' : '0' }}"
                  data-v58-activated="{{ $u->activated_at ? '1' : '0' }}"
                  data-v58-manual="{{ $u->manual_deactivated_at ? '1' : '0' }}"
                  data-v58-recipient="{{ $u->pengajuan?->whatsapp }}"
                  data-v58-reset-url="{{ route('admin.peserta.reset-password', $u) }}"
                  data-v58-deactivate-url="{{ route('admin.peserta.nonaktifkan', $u) }}"
                  data-v58-reactivate-url="{{ route('admin.peserta.aktifkan', $u) }}"
                  data-v58-delete-url="{{ route('admin.peserta.hapus', $u) }}">Kelola Akun</button>
              </div>
            @else
              <span class="v53-dash">—</span>
            @endif
              <a class="v58-link p20-report" href="{{ route('admin.laporan.detail',$u) }}" title="Laporan Kehadiran" aria-label="Laporan kehadiran {{ $u->name }}">Laporan</a>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="v53-empty">Belum ada peserta Magang.</td></tr>
      @endforelse
    </tbody>
  </table></div>
  <div class="panel-pagination">{{ $magangList->links('partials.admin-pagination') }}</div>
</section>
@endif
@if($filters['jenis']!=='Magang')
<section class="panel v53-panel peserta-group-panel">
  <div class="panel-head v53-panel-title"><h2>PKL <span class="v53-group-count">{{ $pklList->total() }}</span></h2></div>
  <div class="table-wrap v53-table-wrap"><table class="v53-table" data-rl-table>
    <thead><tr><th>Peserta</th><th>NIM/NISN</th><th>Asal Instansi</th><th>Periode</th><th>Status</th><th class="v53-action-col">Tindakan</th></tr></thead>
    <tbody>
      @forelse($pklList as $u)
        <tr>
          <td><span class="v43-list-person"><span class="v43-list-avatar">@if($u->profile_photo_path)<img src="{{ route('profil.foto', $u) }}" alt="">@else<img src="{{ asset('images/avatar-user-v43.svg') }}" alt="">@endif</span><span class="pc7201-person-text"><strong>{{ $u->name }}</strong><a class="pc7201-contact-link" href="{{ route('admin.peserta.detail', ['peserta'=>$u,'tab'=>'identitas']) }}#kontak-peserta" aria-label="Kelola identitas dan kontak {{ $u->name }}">Identitas &amp; Kontak</a></span></span></td>
          <td class="mono">{{ $u->pengajuan?->nis_nim ?? '-' }}</td>
          <td>{{ $u->pengajuan?->instansi_pendidikan ?? '-' }}</td>
          <td class="v53-period">{{ $u->pengajuan?->tanggal_mulai?->format('d/m/Y') }} <span class="v53-period-sep">—</span> {{ $u->pengajuan?->tanggal_selesai?->format('d/m/Y') }}</td>
          <td>
            @if($statusPeserta === 'selesai')
              <span class="v53-state v53-state-done">Selesai</span><small class="v54-inactive-label">{{ $u->is_active ? 'Akun Aktif' : 'Akun Nonaktif' }}</small>
            @elseif(!$u->is_active)
              <span class="v53-state v53-state-pending">{{ $u->manual_deactivated_at ? 'Nonaktif' : 'Belum Aktivasi' }}</span>
            @else
              <span class="v53-state v53-state-active">Aktif</span>
            @endif
          </td>
          <td class="v53-action-cell">
            <div class="p20-actions {{ $statusPeserta === 'selesai' ? 'p20-actions-finished' : 'p20-actions-active' }}">
            @if($statusPeserta === 'selesai')
              <div class="v54-actions v55-actions v56-actions">
                @if($u->is_active)
                  <form method="post" action="{{ route('admin.peserta.nonaktifkan', $u) }}"
                    data-confirm="Nonaktifkan akun {{ $u->name }}? Peserta tidak dapat login sampai diaktifkan kembali. Data tetap tersimpan."
                    data-simpkl-dialog-title="Nonaktifkan Akun" data-simpkl-dialog-confirm="Nonaktifkan">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="v55-disable">Nonaktifkan</button>
                  </form>
                  <button type="button" class="v54-delete" data-v54-delete
                    data-v54-url="{{ route('admin.peserta.hapus', $u) }}"
                    data-v54-nis="{{ $u->pengajuan?->nis_nim }}"
                    data-v54-name="{{ $u->name }}" data-v54-state="{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}">Hapus</button>
                @elseif(!$u->manual_deactivated_at)
                  {{-- Akun nonaktif lama tetap dapat dikelola. --}}
                  @if($u->activated_at)
                    <form method="post" action="{{ route('admin.peserta.aktifkan', $u) }}"
                      data-confirm="Aktifkan kembali akun {{ $u->name }}? Peserta dapat login kembali."
                      data-simpkl-dialog-title="Aktifkan Kembali" data-simpkl-dialog-confirm="Aktifkan">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="v55-enable">Aktifkan Kembali</button>
                    </form>
                  @endif
                  <form method="post" action="{{ route('admin.peserta.nonaktifkan', $u) }}"
                    data-confirm="Konfirmasi akun {{ $u->name }} tetap nonaktif berdasarkan keputusan admin."
                    data-simpkl-dialog-title="Tetapkan Akun Nonaktif" data-simpkl-dialog-confirm="Tetapkan Nonaktif">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="v55-disable">Tetapkan Nonaktif</button>
                  </form>
                  <button type="button" class="v54-delete" data-v54-delete
                    data-v54-url="{{ route('admin.peserta.hapus', $u) }}"
                    data-v54-nis="{{ $u->pengajuan?->nis_nim }}"
                    data-v54-name="{{ $u->name }}" data-v54-state="{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}">Hapus</button>
                @else
                  @if($u->activated_at)
                    <form method="post" action="{{ route('admin.peserta.aktifkan', $u) }}"
                      data-confirm="Aktifkan kembali akun {{ $u->name }}? Peserta dapat login kembali."
                      data-simpkl-dialog-title="Aktifkan Kembali" data-simpkl-dialog-confirm="Aktifkan">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="v55-enable">Aktifkan Kembali</button>
                    </form>
                  @endif
                  <button type="button" class="v54-delete" data-v54-delete
                    data-v54-url="{{ route('admin.peserta.hapus', $u) }}"
                    data-v54-nis="{{ $u->pengajuan?->nis_nim }}"
                    data-v54-name="{{ $u->name }}" data-v54-state="{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}">Hapus</button>
                @endif
              </div>
            @elseif($statusPeserta === 'aktif')
              <div class="v58-row-actions">
                <button type="button" class="v58-link" data-v58-period
                  data-v58-name="{{ $u->name }}"
                  data-v58-start="{{ $u->pengajuan?->tanggal_mulai?->format('Y-m-d') }}"
                  data-v58-end="{{ $u->pengajuan?->tanggal_selesai?->format('Y-m-d') }}"
                  data-v58-period-url="{{ route('admin.peserta.periode', $u) }}">Ubah Periode</button>
                <button type="button" class="v58-link" data-v58-account
                  data-v58-name="{{ $u->name }}" data-v58-nis="{{ $u->pengajuan?->nis_nim }}"
                  data-v58-active="{{ $u->is_active ? '1' : '0' }}"
                  data-v58-activated="{{ $u->activated_at ? '1' : '0' }}"
                  data-v58-manual="{{ $u->manual_deactivated_at ? '1' : '0' }}"
                  data-v58-recipient="{{ $u->pengajuan?->whatsapp }}"
                  data-v58-reset-url="{{ route('admin.peserta.reset-password', $u) }}"
                  data-v58-deactivate-url="{{ route('admin.peserta.nonaktifkan', $u) }}"
                  data-v58-reactivate-url="{{ route('admin.peserta.aktifkan', $u) }}"
                  data-v58-delete-url="{{ route('admin.peserta.hapus', $u) }}">Kelola Akun</button>
              </div>
            @else
              <span class="v53-dash">—</span>
            @endif
              <a class="v58-link p20-report" href="{{ route('admin.laporan.detail',$u) }}" title="Laporan Kehadiran" aria-label="Laporan kehadiran {{ $u->name }}">Laporan</a>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="v53-empty">Belum ada peserta PKL.</td></tr>
      @endforelse
    </tbody>
  </table></div>
  <div class="panel-pagination">{{ $pklList->links('partials.admin-pagination') }}</div>
</section>
@endif
                                           
<style>
.v56-actions{gap:7px;white-space:normal}
.v56-actions form{display:inline-flex;margin:0}
.v56-actions .v55-disable,.v56-actions .v55-enable,.v56-actions .v54-delete{font-size:11px;min-height:34px;padding:7px 10px;white-space:nowrap}
.v56-actions .v55-enable{border-color:#b4dfc7;color:#147345;background:#f3fbf6}
.v56-actions .v55-enable:hover{background:#e5f6eb}
.v56-actions .v56-delete-locked,.v56-actions .v56-delete-locked:hover{
  color:#9fa9b8;background:#f3f5f7;border-color:#e0e5eb;cursor:not-allowed;opacity:.72
}
@media(max-width:900px){.v56-actions{justify-content:flex-end;flex-wrap:wrap}}
</style>
                                
<style>
.v55-actions{gap:8px;align-items:center;flex-wrap:wrap;justify-content:flex-end}
.v55-actions form{display:inline-flex;margin:0}
.v55-disable,.v55-enable{padding:8px 11px;border-radius:8px;font-family:inherit;font-size:11px;font-weight:750;white-space:nowrap;cursor:pointer;background:#fff;border:1px solid #d8e0ea;color:#33465f}
.v55-disable:hover,.v55-enable:hover{background:#f5f7fa}
.v55-disable{border-color:#e4bdc5;color:#9b243b}
.v55-disable:hover{background:#fff2f4}
.v55-actions .v54-delete{white-space:nowrap}
@media(max-width:800px){.v55-actions{justify-content:flex-start}}
</style>
                                   
                                     
<style>
/* Tombol tindakan peserta yang sudah dipakai sejak v5.4-v5.6 */
.v54-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:7px;white-space:nowrap}
.v54-delete{display:inline-flex;align-items:center;justify-content:center;background:#fff;border:1px solid #e6ccd2;padding:8px 10px;border-radius:8px;font-size:11px;font-weight:700;line-height:1.2;color:#9b2440;cursor:pointer;font-family:inherit}
.v54-delete:hover:not(:disabled){background:#fff5f6}
.v54-inactive-label{display:block;margin-top:5px;font-size:10px;color:#79899b;font-weight:600}

/* Dialog konfirmasi penghapusan: singkat, konsisten, dan responsif */
.v54-modal.v57-modal{border:1px solid #e6eaf0;border-radius:15px;padding:0;width:min(100% - 32px,420px);max-width:420px;max-height:min(90vh,640px);overflow-y:auto;background:#fff;color:#1d2d43;box-shadow:0 18px 60px rgba(25,35,52,.18);box-sizing:border-box}
.v54-modal.v57-modal::backdrop{background:rgba(15,27,42,.46);backdrop-filter:blur(2px)}
.v57-modal .v54-modal-body{padding:24px}
.v57-modal .v57-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin:0 0 8px}
.v57-modal h3{font-size:19px;line-height:1.3;font-weight:750;letter-spacing:-.25px;color:#21324a;margin:0}
.v57-modal .v57-close{border:0;background:transparent;color:#7b8799;font-size:23px;line-height:1;padding:0 3px;cursor:pointer;border-radius:6px;min-width:28px;min-height:28px}
.v57-modal .v57-close:hover{background:#f3f5f8;color:#34465e}
.v57-modal .v57-description{margin:0 0 18px;font-size:13px;line-height:1.55;color:#5c6d83}
.v57-modal .v57-person{border:1px solid #edf0f4;border-radius:10px;background:#f8fafc;padding:12px 14px;margin:0 0 18px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.v57-modal .v57-person-name{min-width:0;font-size:14px;line-height:1.4;font-weight:750;color:#253953;overflow-wrap:anywhere}
.v57-modal .v57-person-code{font-size:12px;color:#65768c;margin-top:2px}
.v57-modal .v57-state{font-size:11px;font-weight:700;background:#edf0f4;color:#64748b;border-radius:6px;padding:5px 8px;white-space:nowrap}
.v57-modal .v54-field{margin:0}
.v57-modal .v54-field label{display:block;font-size:12px;font-weight:700;color:#3d5068;margin:0 0 8px}
.v57-modal .v54-field strong{color:#9e2540}
.v57-modal input[type=text],.v57-modal input[type=password]{width:100%;height:44px;padding:10px 12px;border:1px solid #d7dfe8;border-radius:9px;background:#fff;color:#263954;outline:none;font:inherit;font-size:13px;box-sizing:border-box;transition:border-color .15s,box-shadow .15s}
.v57-modal input[type=text]:focus,.v57-modal input[type=password]:focus{border-color:#a62c45;box-shadow:0 0 0 3px rgba(166,44,69,.10)}
.v57-modal input[type=text]::placeholder{color:#a7b2c2}
#v54-delete-modal .v57-delete-warning{margin:0 0 14px;padding:10px 12px;background:#fbf3f3;border-left:3px solid #6f171c;border-radius:4px;color:#71383e;font-size:12px;line-height:1.5}
#v54-delete-modal .v57-consent{display:flex;align-items:flex-start;gap:9px;margin-top:13px;font-size:12px;line-height:1.5;color:#45556c;cursor:pointer}
#v54-delete-modal .v57-consent input{flex:0 0 auto;appearance:auto;width:16px;height:16px;margin:2px 0 0;accent-color:#6f171c}
#v54-delete-modal .v54-modal-actions{margin-top:17px}
#v54-delete-modal .v57-person{margin-bottom:12px}
#v54-delete-modal .v57-description{margin-bottom:12px}
.v57-modal .v54-modal-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:24px}
.v57-modal .v54-modal-actions button{appearance:none;font:inherit;font-size:12px;font-weight:750;border-radius:9px;padding:10px 15px;min-height:39px;cursor:pointer;transition:background .15s;white-space:nowrap}
.v57-modal #v54-cancel{color:#42556c;border:1px solid #dce3eb;background:#fff}
.v57-modal #v54-cancel:hover{background:#f4f7fa}
.v57-modal .v54-confirm{color:#fff;background:#a3213c;border:1px solid #a3213c}
.v57-modal .v54-confirm:hover:not(:disabled){background:#8d1931}
.v57-modal .v54-confirm:disabled{background:#d8a7b1;border-color:#d8a7b1;opacity:1;cursor:not-allowed}
@media(max-width:440px){.v57-modal .v54-modal-body{padding:20px}.v57-modal .v54-modal-actions{display:grid;grid-template-columns:1fr 1fr}.v57-modal .v54-modal-actions button{padding:10px 8px}}
</style>
                                       
<style>
.v58-row-actions{display:flex;align-items:center;justify-content:flex-end;gap:6px;flex-wrap:wrap}
.v58-link{border:1px solid #e0e6ee;border-radius:8px;background:#fff;color:#354861;cursor:pointer;font:inherit;font-size:11px;font-weight:700;padding:8px 10px;white-space:nowrap}
.v58-link:hover{border-color:#b9c6d5;background:#f7f9fb}
.v58-modal{border:none;border-radius:14px;padding:0;width:min(440px,calc(100vw - 32px));max-height:calc(100vh - 36px);overflow:auto;box-shadow:0 18px 70px rgba(13,29,54,.22);color:#273a52}
.v58-modal::backdrop{background:rgba(15,25,43,.54)}
.v58-content{padding:24px}
.v58-header{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:10px}
.v58-header h3{margin:0;font-size:18px;font-weight:800;color:#20344f}
.v58-x{appearance:none;border:0;background:transparent;font-size:22px;color:#8895a5;cursor:pointer}
.v58-intro{font-size:12px;color:#687990;margin:0 0 19px}
.v58-field{display:block;margin:0 0 14px}
.v58-field span{display:block;font-size:12px;font-weight:700;color:#42556c;margin-bottom:7px}
.v58-field input,.v58-field textarea{width:100%;box-sizing:border-box;border:1px solid #dce4ed;border-radius:8px;padding:10px 11px;background:#fff;color:#273a52;font:inherit;font-size:13px}
.v58-field textarea{min-height:65px;resize:vertical}
.v58-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:19px}
.v58-btn{border:1px solid #dce4ed;border-radius:8px;background:#fff;color:#354861;font:inherit;font-size:12px;font-weight:750;padding:10px 14px;cursor:pointer}
.v58-primary{background:#981b34;color:white;border-color:#981b34}
.v58-primary:hover{background:#81142b}
.v58-stack{display:grid;gap:10px}
.v58-stack form{margin:0}
.v58-stack button{width:100%;text-align:left;border:1px solid #e0e6ee;border-radius:9px;background:#fff;padding:11px 13px;font:inherit;font-size:12px;font-weight:750;color:#334a64;cursor:pointer}
.v58-stack button:hover:not(:disabled){background:#f6f8fb}
.v58-stack button:disabled{opacity:.43;cursor:not-allowed}
.v58-stack .v58-danger{color:#a42b40;border-color:#f0d6dd}
.v58-stack .v58-success{color:#18714b;border-color:#c6e6d5}
.v58-hint{margin:12px 0 0;font-size:11px;color:#708198;line-height:1.5}

/* SIMPKL-V59-MODAL-AKUN-CSS: scoped to the account dialog. */
/* SIMPKL-V61-BLUR-MODAL-KELOLA-AKUN: blur hanya pada latar modal Kelola Akun. */
#v58-account-modal.v59-modal::backdrop {
  background: rgba(17, 27, 45, .36);
  -webkit-backdrop-filter: blur(6px);
  backdrop-filter: blur(6px);
}

.v59-modal{width:min(460px,calc(100vw - 32px));border:1px solid #e5e9f0;border-radius:15px;box-shadow:0 24px 74px rgba(21,34,52,.24);font-family:inherit}
.v59-content{color:#24354c}
.v59-header{display:flex;align-items:center;justify-content:space-between;padding:19px 22px 13px}
.v59-header h3{margin:0;color:#203450;font-size:17px;line-height:1.35;font-weight:750;letter-spacing:-.3px}
.v59-close{display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;font-size:24px;line-height:1;color:#718099}
.v59-close:hover{background:#f1f3f7;color:#2c3f59}
.v59-close:focus-visible,.v59-action-item:focus-visible,.v59-delete-btn:focus-visible{outline:3px solid #be8c98;outline-offset:2px}
.v59-profile{display:flex;gap:11px;align-items:center;margin:1px 22px 21px;padding:13px;background:#f6f8fa;border:1px solid #edf0f4;border-radius:11px}
.v59-avatar{flex:0 0 39px;width:39px;height:39px;display:grid;place-items:center;border-radius:10px;background:#fff;color:#6d7890;border:1px solid #e2e8ee}
.v59-person{min-width:0;display:flex;flex:1;flex-direction:column;gap:3px}
.v59-person strong{display:block;font-size:13px;font-weight:750;color:#243752;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.v59-person>span{font-size:11px;color:#73829a;line-height:1.35}
.v59-state{flex:0 0 auto;display:inline-flex;align-items:center;padding:5px 9px;border-radius:7px;font-size:11px;font-weight:750;color:#465971;background:#e9edf2}
.v59-state.is-active{background:#e3f4e9;color:#167649}
.v59-state.is-inactive{background:#f1e8eb;color:#93465a}
.v59-state.is-pending{background:#fff1db;color:#94630c}
.v59-actions{padding:0 22px 20px}
.v59-section-label{font-size:10px;font-weight:800;letter-spacing:.065em;color:#8a97a9;margin-bottom:10px}
.v59-action-form{margin:0!important}
.v59-action-form + .v59-action-form:not([hidden]){margin-top:8px!important}
.v59-action-form[hidden]{display:none!important}
.v59-action-item{width:100%;display:flex;align-items:center;gap:11px;min-height:46px;border:1px solid #e3e8ee;border-radius:9px;background:#fff;color:#31455f;text-align:left;font-family:inherit;font-size:12.5px;font-weight:700;padding:9px 12px;cursor:pointer;transition:background-color .15s,border-color .15s}
.v59-action-item:hover:not(:disabled){background:#f7f9fb;border-color:#c8d3e0}
.v59-action-item:disabled{opacity:.48;cursor:not-allowed}
.v59-action-icon{width:24px;display:grid;place-items:center;color:#61758e;flex:0 0 24px}
.v59-action-warning .v59-action-icon{color:#aa4255}
.v59-action-success .v59-action-icon{color:#257856}
.v59-action-chevron{margin-left:auto;color:#a2adba;font-size:24px;line-height:1;font-weight:400}
.v59-footer{border-top:1px solid #edf0f4;padding:13px 22px 17px;display:flex;justify-content:flex-end}
.v59-delete-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:33px;padding:7px 10px;border:1px solid transparent;border-radius:8px;background:transparent;color:#ae344a;cursor:pointer;font:inherit;font-size:11.5px;font-weight:700}
.v59-delete-btn:not(:disabled):hover{background:#fff1f2;border-color:#f3d5dc}
.v59-delete-btn:disabled{color:#9ca8b5;cursor:not-allowed}
.v59-delete-btn:disabled .v59-lock{display:block}
.v59-delete-btn:not(:disabled) .v59-lock{display:none}
@media (max-width:480px){.v59-header{padding:16px 17px 12px}.v59-profile{margin:1px 17px 18px}.v59-actions{padding:0 17px 18px}.v59-footer{padding:12px 17px 14px}.v59-state{font-size:10px}}

#v58-account-modal.v59-modal{width:min(520px,calc(100vw - 28px));max-height:calc(100dvh - 28px);padding:0;overflow:auto;overscroll-behavior:contain;background:#fff;color:#24354c;scrollbar-width:thin}
#v58-account-modal .v59-header{position:sticky;top:0;z-index:2;background:#fff;padding:16px 22px;border-bottom:1px solid #e5e9ee;gap:10px}
#v58-account-modal .v59-header h3{font-size:18px;line-height:1.35;flex:1;min-width:0}
#v58-account-modal .v59-close,#v58-account-modal .pw726-back{flex:0 0 36px;width:36px;height:36px;display:grid;place-items:center;padding:0;border:0;background:#f4f6f8;color:#4b5d73;border-radius:7px;cursor:pointer}
#v58-account-modal .pw726-back[hidden],#v58-account-modal .pw725-fields[hidden],#v58-account-modal .pw725-recipient[hidden]{display:none!important}
#v58-account-modal .v59-profile{margin:16px 22px;padding:12px;background:#f7f8fa;border:0;border-radius:8px;gap:10px}
#v58-account-modal .v59-person strong{font-size:14px;white-space:normal;overflow-wrap:anywhere}
#v58-account-modal .v59-person>span{font-size:12px;overflow-wrap:anywhere;color:#536477}
#v58-account-modal .v59-actions{padding:0 22px 20px}
#v58-account-modal .v59-section-label{font-size:11px;letter-spacing:.04em;color:#536477;margin-bottom:10px}
#v58-account-modal .v59-action-item{min-height:48px;border-radius:7px;font-size:14px;padding:11px 12px}
#v58-account-modal .v59-footer{padding:12px 22px;gap:8px}
#v58-account-modal.pw726-reset-open :is(.v59-section-label,#v58-reset-btn,#v58-deactivate-form,#v58-reactivate-form,.v59-footer){display:none!important}
#v58-account-modal .pw725-fields{display:grid;gap:14px;min-width:0;margin:0;padding:0;background:transparent;border:0}
#v58-account-modal .pw726-intro{margin:0;display:grid;gap:4px;line-height:1.5}
#v58-account-modal .pw726-intro strong{font-size:14px;color:#24354c}
#v58-account-modal .pw725-fields p,#v58-account-modal .pw726-intro span{margin:0;font-size:13px;line-height:1.5;color:#536477}
#v58-account-modal .pw726-delivery{display:grid;gap:7px;min-width:0}
#v58-account-modal .pw726-delivery>label{font-size:13px;font-weight:650;color:#354861}
#v58-account-modal .pw725-fields select{box-sizing:border-box;width:100%;min-width:0;min-height:44px;padding:10px 12px;border:1px solid #cfd8e2;border-radius:7px;background:#fff;color:#24354c;font:inherit;font-size:14px}
#v58-account-modal .pw725-recipient{display:grid;gap:6px;min-width:0;padding:12px;background:#f7f8fa;border-radius:7px;overflow-wrap:anywhere}
#v58-account-modal .pw725-recipient>span{font-size:12px;color:#536477}
#v58-account-modal .pw725-recipient>strong{font-size:15px;font-variant-numeric:tabular-nums;color:#24354c}
#v58-account-modal .pw725-check{display:flex;align-items:flex-start;gap:9px;margin:6px 0 0;padding:9px 0 0;border-top:1px solid #e1e6eb;color:#354861;font-size:13px;line-height:1.45;cursor:pointer}
#v58-account-modal .pw725-check input{appearance:auto;width:18px;height:18px;flex:0 0 18px;margin:1px 0 0;accent-color:#781e29}
#v58-account-modal .pw726-actions{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2fr);gap:8px;padding-top:14px;border-top:1px solid #e5e9ee}
#v58-account-modal .pw726-actions button{font:inherit;font-size:13px;font-weight:650;min-height:44px;line-height:1.35;white-space:normal;padding:10px 9px;border-radius:7px;cursor:pointer}
#v58-account-modal #pw725-submit{width:100%;background:#781e29;color:#fff;border:1px solid #781e29;text-align:center}
#v58-account-modal #pw725-submit:disabled{background:#eee5e6;color:#70565a;border-color:#e2d8da;cursor:not-allowed;opacity:1}
#v58-account-modal :is(button,select,input):focus-visible{outline:2px solid #9a454b;outline-offset:2px}
@media(max-width:480px){#v58-account-modal .v59-header{padding:12px 15px}#v58-account-modal .v59-profile{margin:12px 15px}#v58-account-modal .v59-actions{padding:0 15px 16px}#v58-account-modal .v59-footer{padding:12px 15px}#v58-account-modal .pw725-fields{gap:12px}#v58-account-modal .pw726-actions{grid-template-columns:minmax(0,1fr) minmax(0,2fr)}#v58-account-modal .pw725-fields select{font-size:16px}}

#v58-account-modal .pw727-summary{display:none}
#v58-account-modal.pw726-reset-open{width:min(460px,calc(100vw - 24px));border-radius:10px;box-shadow:0 16px 48px rgba(21,34,52,.17)}
#v58-account-modal.pw726-reset-open .v59-header{padding:14px 20px;border:0;gap:8px}
#v58-account-modal.pw726-reset-open .v59-header h3{font-size:18px;font-weight:700;letter-spacing:-.2px;outline:none}
#v58-account-modal.pw726-reset-open :is(.v59-close,.pw726-back){background:transparent;border-radius:5px;width:32px;height:32px;flex-basis:32px}
#v58-account-modal.pw726-reset-open .pw727-summary{display:block;margin:0 20px 14px;color:#536477;font-size:13px;line-height:1.5}
#v58-account-modal.pw726-reset-open .v59-profile{margin:0 20px 16px;padding:0 0 12px;background:transparent;border:0;border-bottom:1px solid #e5e9ee;border-radius:0;gap:8px}
#v58-account-modal.pw726-reset-open .v59-avatar{display:none}
#v58-account-modal.pw726-reset-open .v59-person strong{font-size:14px;line-height:1.45}
#v58-account-modal.pw726-reset-open .v59-person>span{font-size:12px}
#v58-account-modal.pw726-reset-open .v59-state{background:transparent;padding:0;font-size:12px}
#v58-account-modal.pw726-reset-open .v59-actions{padding:0 20px 18px}
#v58-account-modal.pw726-reset-open .pw725-fields{gap:13px}
#v58-account-modal.pw726-reset-open .pw726-delivery{gap:6px}
#v58-account-modal.pw726-reset-open .pw725-fields select{min-height:42px;border-radius:5px;padding:9px 10px}
#v58-account-modal.pw726-reset-open .pw725-recipient{padding:0;background:transparent;border:0;border-radius:0;gap:5px}
#v58-account-modal.pw726-reset-open .pw725-recipient>span{font-size:13px;font-weight:650;color:#354861}
#v58-account-modal.pw726-reset-open .pw725-recipient>strong{font-size:15px;font-weight:650;line-height:1.5}
#v58-account-modal.pw726-reset-open .pw725-check{margin:4px 0 0;padding:5px 0;border:0;gap:8px;font-size:13px;line-height:1.45}
#v58-account-modal.pw726-reset-open .pw727-note{font-size:12px;line-height:1.45;color:#536477}
#v58-account-modal.pw726-reset-open .pw726-actions{display:flex;justify-content:flex-end;gap:8px;padding-top:12px;border-top:1px solid #e5e9ee}
#v58-account-modal.pw726-reset-open .pw726-actions button{min-height:42px;border-radius:5px;padding:9px 16px;flex:0 1 auto;width:auto}
#v58-account-modal.pw726-reset-open #pw725-submit{width:auto;min-width:126px}
@media(max-width:480px){#v58-account-modal.pw726-reset-open .v59-header{padding:10px 16px}#v58-account-modal.pw726-reset-open .pw727-summary{margin:0 16px 12px}#v58-account-modal.pw726-reset-open .v59-profile{margin:0 16px 12px}#v58-account-modal.pw726-reset-open .v59-actions{padding:0 16px 16px}#v58-account-modal.pw726-reset-open .pw725-fields{gap:11px}#v58-account-modal.pw726-reset-open .pw726-actions button{flex:1;min-width:0;padding:9px 6px}#v58-account-modal.pw726-reset-open #pw725-submit{flex:1.6;min-width:0}}
</style>
                                              
<style>
/* SIMPKL v6.0: gaya khusus modal Ubah Periode; tidak mengubah modal lain. */
#v58-period-modal.v60-period-modal {
  width: min(530px, calc(100vw - 30px));
  max-height: min(90vh, 720px);
  padding: 0;
  border: 1px solid #e3e8ef;
  border-radius: 16px;
  background: #fff;
  color: #25364e;
  overflow: auto;
  box-shadow: 0 26px 90px rgba(18, 31, 50, .28);
  font-family: inherit;
}
#v58-period-modal.v60-period-modal::backdrop {
  background: rgba(17, 27, 45, .36);
  -webkit-backdrop-filter: blur(6px);
  backdrop-filter: blur(6px);
}
#v58-period-modal .v60-period-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 19px 24px 16px;
  border-bottom: 1px solid #edf0f4;
}
#v58-period-modal .v60-period-header h3 {
  margin: 0;
  color: #203451;
  font: inherit;
  font-size: 18px;
  font-weight: 750;
  line-height: 1.4;
  letter-spacing: -.2px;
}
#v58-period-modal .v60-close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 32px;
  width: 32px;
  height: 32px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: #758399;
  cursor: pointer;
  font: inherit;
  font-size: 23px;
  line-height: 1;
}
#v58-period-modal .v60-close:hover { background: #f2f4f7; color: #32455e; }
#v58-period-modal .v60-period-body { padding: 20px 24px 0; }
#v58-period-modal .v60-period-person {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  padding: 11px 13px;
  background: #f6f8fb;
  border: 1px solid #e9edf3;
  border-radius: 10px;
}
#v58-period-modal .v60-person-icon {
  display: grid;
  place-items: center;
  flex: 0 0 36px;
  width: 36px;
  height: 36px;
  border: 1px solid #e5eaf0;
  border-radius: 9px;
  background: #fff;
  color: #6a7c91;
}
#v58-period-modal .v60-person-caption {
  display: block;
  margin-bottom: 2px;
  color: #8792a1;
  font-size: 11px;
  line-height: 1.3;
}
#v58-period-modal #v58-period-person {
  display: block;
  max-width: 340px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #263951;
  font-size: 13px;
  font-weight: 750;
  line-height: 1.45;
}
#v58-period-modal .v60-period-dates {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 13px;
}
#v58-period-modal .v60-period-field { display: block; min-width: 0; margin: 0 0 16px; }
#v58-period-modal .v60-period-field > span {
  display: block;
  margin-bottom: 7px;
  color: #435670;
  font-size: 12px;
  font-weight: 700;
}
#v58-period-modal .v60-period-field small { color: #8a97a9; font-size: 11px; font-weight: 500; }
#v58-period-modal .v60-period-field input,
#v58-period-modal .v60-period-field textarea {
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
  padding: 11px 12px;
  border: 1px solid #dbe3ec;
  border-radius: 9px;
  background: #fff;
  color: #293d55;
  font: inherit;
  font-size: 13px;
  line-height: 1.45;
  color-scheme: light;
  outline: none;
  transition: border-color .16s, box-shadow .16s;
}
#v58-period-modal .v60-period-field textarea { min-height: 74px; resize: vertical; }
#v58-period-modal .v60-period-field input:focus,
#v58-period-modal .v60-period-field textarea:focus {
  border-color: #a52c43;
  box-shadow: 0 0 0 3px rgba(153, 29, 55, .09);
}
#v58-period-modal .v60-period-footer {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
  margin: 5px -24px 0;
  padding: 15px 24px 17px;
  border-top: 1px solid #edf0f4;
  background: #fff;
}
#v58-period-modal .v60-period-btn {
  min-height: 37px;
  padding: 9px 15px;
  border: 1px solid #dde4ed;
  border-radius: 9px;
  background: #fff;
  color: #465872;
  font: inherit;
  font-size: 12px;
  font-weight: 750;
  cursor: pointer;
}
#v58-period-modal .v60-period-btn:hover { background: #f7f8fa; }
#v58-period-modal .v60-period-save {
  border-color: #981d36;
  background: #981d36;
  color: #fff;
}
#v58-period-modal .v60-period-save:hover { background: #81152d; }
#v58-period-modal .v60-period-btn:focus-visible,
#v58-period-modal .v60-close:focus-visible {
  outline: 3px solid #c7929e;
  outline-offset: 2px;
}
@media (max-width: 520px) {
  #v58-period-modal .v60-period-header { padding: 17px 18px 14px; }
  #v58-period-modal .v60-period-body { padding: 17px 18px 0; }
  #v58-period-modal .v60-period-dates { grid-template-columns: 1fr; gap: 0; }
  #v58-period-modal .v60-period-footer { margin: 3px -18px 0; padding: 14px 18px 16px; }
  #v58-period-modal #v58-period-person { max-width: 230px; }
}
@media (prefers-reduced-motion: reduce) {
  #v58-period-modal .v60-period-field input,
  #v58-period-modal .v60-period-field textarea { transition: none; }
}
</style>
<dialog class="v58-modal v60-period-modal" id="v58-period-modal" aria-labelledby="v58-period-title">
  <header class="v60-period-header">
    <h3 id="v58-period-title">Ubah Periode</h3>
    <button type="button" class="v60-close" data-v58-close aria-label="Tutup" title="Tutup">&times;</button>
  </header>
  <div class="v60-period-body">
    <div class="v60-period-person">
      <span class="v60-person-icon" aria-hidden="true">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20v-1.2a7 7 0 0 1 14 0V20"/></svg>
      </span>
      <span><span class="v60-person-caption">Peserta</span><strong id="v58-period-person"></strong></span>
    </div>
    <form method="post" id="v58-period-form" action="">
      @csrf
      @method('PATCH')
      <div class="v60-period-dates">
        <label class="v60-period-field"><span>Tanggal Mulai</span><input type="date" name="tanggal_mulai" id="v58-period-start" required></label>
        <label class="v60-period-field"><span>Tanggal Selesai</span><input type="date" name="tanggal_selesai" id="v58-period-end" required></label>
      </div>
      <label class="v60-period-field"><span>Catatan <small>(opsional)</small></span><textarea name="alasan" maxlength="300" rows="2"></textarea></label>
      <footer class="v60-period-footer">
        <button type="button" class="v60-period-btn" data-v58-close>Batal</button>
        <button type="submit" class="v60-period-btn v60-period-save">Simpan Periode</button>
      </footer>
    </form>
  </div>
</dialog>
                                           
<dialog class="v58-modal v59-modal" id="v58-account-modal" aria-labelledby="v58-account-title">
  <div class="v59-content">
    <header class="v59-header">
      <button type="button" class="pw726-back" id="pw726-back" hidden aria-label="Kembali ke Kelola Akun"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
      <h3 id="v58-account-title" tabindex="-1">Kelola Akun</h3>
      <button class="v58-x v59-close" type="button" data-v58-close aria-label="Tutup dialog" title="Tutup">&times;</button>
    </header>

    <p class="pw727-summary">Kata sandi sementara dibuat otomatis.</p>
    <div class="v59-profile">
      <span class="v59-avatar" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.2-4.1 2.7-6.4 7-6.4s6.8 2.3 7 6.4"/></svg>
      </span>
      <div class="v59-person">
        <strong id="v58-account-person">Peserta</strong>
        <span>NIM/NISN <span id="v59-account-nis">—</span></span>
      </div>
      <span id="v59-account-state" class="v59-state">—</span>
    </div>

    <div class="v59-actions">
      <div class="v59-section-label">PENGATURAN AKUN</div>
      <form class="v59-action-form" method="post" id="v58-reset-form" action="">
        @csrf
        <button type="button" id="v58-reset-btn" class="v59-action-item" aria-expanded="false" aria-controls="pw725-fields">
          <span class="v59-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="m11 12 9-9m-3 0h3v3m-6 3 3 3"/></svg></span>
          <span>Reset Kata Sandi</span>
          <span class="v59-action-chevron" aria-hidden="true">›</span>
        </button>
        <div id="pw725-fields" class="pw725-fields" hidden>
          <div class="pw726-delivery">
            <label for="pw725-mode">Metode pengiriman</label>
            <select id="pw725-mode" name="delivery_mode"><option value="whatsapp">Kirim melalui WhatsApp</option><option value="manual">Serahkan langsung</option></select>
          </div>
          <input type="hidden" name="recipient" id="pw725-recipient">
          <div id="pw725-recipient-wrap" class="pw725-recipient">
            <span>Nomor tujuan</span>
            <strong id="pw725-recipient-label">—</strong>
            <label class="pw725-check"><input type="checkbox" name="verified_recipient" value="1" id="pw725-verified"> <span>Saya memastikan nomor ini milik peserta.</span></label>
          </div>
          <p class="pw727-note">Sesi lama berakhir. Peserta wajib mengganti kata sandi setelah masuk.</p>
          <div class="pw726-actions">
            <button type="button" class="v58-btn" id="pw726-cancel">Batal</button>
            <button type="submit" id="pw725-submit" class="v58-btn v58-primary" disabled>Reset &amp; Kirim</button>
          </div>
        </div>
      </form>
      <form class="v59-action-form" method="post" id="v58-deactivate-form" action="" data-confirm="Nonaktifkan akun peserta?" data-simpkl-dialog-title="Nonaktifkan Akun" data-simpkl-dialog-confirm="Nonaktifkan">
        @csrf @method('PATCH')
        <button type="submit" id="v58-deactivate-btn" class="v59-action-item v59-action-warning">
          <span class="v59-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M8 12h8"/></svg></span>
          <span class="v59-action-text">Nonaktifkan Akun</span>
          <span class="v59-action-chevron" aria-hidden="true">›</span>
        </button>
      </form>
      <form class="v59-action-form" method="post" id="v58-reactivate-form" action="" data-confirm="Aktifkan kembali akun peserta?" data-simpkl-dialog-title="Aktifkan Kembali" data-simpkl-dialog-confirm="Aktifkan">
        @csrf @method('PATCH')
        <button type="submit" id="v58-reactivate-btn" class="v59-action-item v59-action-success">
          <span class="v59-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m8 12 3 3 5-6"/></svg></span>
          <span>Aktifkan Kembali</span>
          <span class="v59-action-chevron" aria-hidden="true">›</span>
        </button>
      </form>
    </div>

    <footer class="v59-footer" style="gap:8px;flex-wrap:wrap;align-items:center">
      <button type="button" id="v58-delete-btn" class="v59-delete-btn" disabled title="Hapus peserta secara permanen">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 4h4M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg>
        <span>Hapus Permanen</span>
        <svg class="v59-lock" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
      </button>
    </footer>
  </div>
</dialog>
{{-- Tombol proxy dibuat sebelum skrip konfirmasi hapus v5.7 memasang event listener. --}}
<button type="button" data-v54-delete data-v58-delete-proxy hidden disabled></button>
<script>
(function () {
  'use strict';
  var periodModal = document.getElementById('v58-period-modal');
  var accountModal = document.getElementById('v58-account-modal');
  if (!periodModal || !accountModal || !periodModal.showModal || !accountModal.showModal) return;
  // Close the native top-layer dialog BEFORE the global confirmation is opened.
  window.addEventListener('submit', function (event) {
    if (accountModal.open && ['v58-deactivate-form','v58-reactivate-form'].includes(event.target.id)) {
      accountModal.close();
    }
  }, true);
  var resetForm = document.getElementById('v58-reset-form');
  var resetButton = document.getElementById('v58-reset-btn');
  var resetFields = document.getElementById('pw725-fields');
  var resetMode = document.getElementById('pw725-mode');
  var resetVerified = document.getElementById('pw725-verified');
  var resetRecipient = document.getElementById('pw725-recipient');
  var resetSubmit = document.getElementById('pw725-submit');
  var resetBack = document.getElementById('pw726-back');
  var resetCancel = document.getElementById('pw726-cancel');
  var accountTitle = document.getElementById('v58-account-title');
  var sendingReset = false;
  function updateResetMode() {
    var send = resetMode.value === 'whatsapp';
    document.getElementById('pw725-recipient-wrap').hidden = !send;
    resetVerified.required = send;
    resetSubmit.disabled = sendingReset || (send && !resetVerified.checked);
    resetSubmit.textContent = send ? 'Reset & Kirim' : 'Reset Kata Sandi';
  }
  function clearResetForm() {
    resetFields.hidden = true;
    accountModal.classList.remove('pw726-reset-open');
    accountTitle.textContent = 'Kelola Akun';
    resetBack.hidden = true;
    resetBack.disabled = false;
    resetCancel.disabled = false;
    resetMode.disabled = false;
    resetButton.setAttribute('aria-expanded','false');
    resetVerified.checked = false;
    resetMode.value = 'whatsapp';
    resetSubmit.disabled = false;
    sendingReset = false;
    updateResetMode();
  }
  resetButton.addEventListener('click', function () {
    if (resetFields.hidden) {
      resetFields.hidden = false;
      accountModal.classList.add('pw726-reset-open');
      accountTitle.textContent = 'Reset Kata Sandi';
      resetBack.hidden = false;
      accountModal.scrollTop = 0;
      resetButton.setAttribute('aria-expanded','true');
      accountTitle.focus();
    } else clearResetForm();
  });
  function backToAccount() {
    if (sendingReset) return;
    clearResetForm();
    accountModal.scrollTop = 0;
    resetButton.focus();
  }
  resetBack.addEventListener('click', backToAccount);
  resetCancel.addEventListener('click', backToAccount);
  accountModal.addEventListener('cancel',function(event) {
    if (sendingReset) { event.preventDefault(); return; }
    if (!resetFields.hidden) { event.preventDefault(); backToAccount(); }
  });
  resetMode.addEventListener('change',updateResetMode);
  resetVerified.addEventListener('change',updateResetMode);
  resetForm.addEventListener('submit',function (event) {
    if (resetFields.hidden || sendingReset) { event.preventDefault(); return; }
    sendingReset = true;
    resetBack.disabled = true;
    resetCancel.disabled = true;
    resetSubmit.disabled = true;
    resetSubmit.textContent = 'Memproses…';
  });
  accountModal.addEventListener('close',function () { if (!sendingReset) clearResetForm(); });
  window.addEventListener('pageshow',clearResetForm);
  document.querySelectorAll('[data-v58-close]').forEach(function (btn) {
    btn.addEventListener('click', function () { if (btn.closest('dialog') === accountModal && sendingReset) return; btn.closest('dialog').close(); });
  });
  [periodModal, accountModal].forEach(function (modal) {
    modal.addEventListener('click', function (e) { if (e.target === modal && !(modal === accountModal && sendingReset)) modal.close(); });
  });
  document.querySelectorAll('[data-v58-period]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('v58-period-person').textContent = btn.getAttribute('data-v58-name') || '';
      document.getElementById('v58-period-form').action = btn.getAttribute('data-v58-period-url') || '';
      document.getElementById('v58-period-start').value = btn.getAttribute('data-v58-start') || '';
      document.getElementById('v58-period-end').value = btn.getAttribute('data-v58-end') || '';
      periodModal.showModal();
    });
  });
  document.querySelectorAll('[data-v58-account]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var name = btn.getAttribute('data-v58-name') || 'Peserta';
      var active = btn.getAttribute('data-v58-active') === '1';
      var activated = btn.getAttribute('data-v58-activated') === '1';
      var manual = btn.getAttribute('data-v58-manual') === '1';
      var nis = btn.getAttribute('data-v58-nis') || '—';
      document.getElementById('v59-account-nis').textContent = nis;
      var state = document.getElementById('v59-account-state');
      state.textContent = active ? 'Aktif' : (activated ? 'Nonaktif' : 'Belum Aktif');
      state.className = 'v59-state ' + (active ? 'is-active' : (activated ? 'is-inactive' : 'is-pending'));
      document.getElementById('v58-account-person').textContent = name;
      clearResetForm();
      resetForm.action = btn.getAttribute('data-v58-reset-url') || '';
      resetRecipient.value = btn.getAttribute('data-v58-recipient') || '';
      document.getElementById('pw725-recipient-label').textContent = resetRecipient.value || 'Belum tersedia';
      document.getElementById('v58-deactivate-form').action = btn.getAttribute('data-v58-deactivate-url') || '';
      document.getElementById('v58-reactivate-form').action = btn.getAttribute('data-v58-reactivate-url') || '';
      var reset = document.getElementById('v58-reset-btn');
      var deactivate = document.getElementById('v58-deactivate-btn');
      var reactivate = document.getElementById('v58-reactivate-btn');
      reset.disabled = !active;
      reset.closest('form').hidden = !active;
      deactivate.disabled = !active && manual;
      deactivate.closest('form').hidden = !active && manual;
      deactivate.querySelector('.v59-action-text').textContent = !active ? 'Tetapkan Nonaktif' : 'Nonaktifkan Akun';
      reactivate.disabled = active || !activated;
      reactivate.closest('form').hidden = active || !activated;
      var del = document.getElementById('v58-delete-btn');
      del.disabled = !btn.getAttribute('data-v58-delete-url') || !btn.getAttribute('data-v58-nis');
      del.dataset.state = state.textContent;
      del.dataset.nis = btn.getAttribute('data-v58-nis') || '';
      del.dataset.url = btn.getAttribute('data-v58-delete-url') || '';
      del.dataset.name = name;
      del.title = del.disabled ? 'Data peserta belum lengkap' : 'Hapus peserta secara permanen';
      accountModal.showModal();
    });
  });
  document.getElementById('v58-delete-btn').addEventListener('click', function () {
    if (this.disabled) return;
    var proxy = document.querySelector('[data-v58-delete-proxy]');
    if (!proxy || !this.dataset.nis || !this.dataset.url) return;
    proxy.setAttribute('data-v54-url', this.dataset.url);
    proxy.setAttribute('data-v54-nis', this.dataset.nis);
    proxy.setAttribute('data-v54-name', this.dataset.name || 'Peserta');
    proxy.setAttribute('data-v54-state', this.dataset.state || '—');
    proxy.disabled = false;
    accountModal.close();
    proxy.click();
    proxy.disabled = true;
  });
})();
</script>
<dialog class="v54-modal v57-modal" id="v54-delete-modal" aria-labelledby="v54-title" aria-describedby="v54-description">
  <div class="v54-modal-body">
    <div class="v57-heading">
      <h3 id="v54-title">Hapus Peserta</h3>
      <button type="button" class="v57-close" id="v57-close" aria-label="Tutup dialog">&times;</button>
    </div>
    <p class="v57-description" id="v54-description">Data peserta dan seluruh riwayatnya akan dihapus permanen.</p>
    <div class="v57-person">
      <div>
        <div class="v57-person-name" id="v54-participant-name"></div>
        <div class="v57-person-code">NIM/NISN: <span id="v57-participant-nis"></span></div>
      </div>
      <span class="v57-state" id="v6511-delete-state">—</span>
    </div>
    <form method="post" id="v54-delete-form" action="">
      @csrf
      @method('DELETE')
      <input id="v54-nis" name="konfirmasi_nis" type="hidden" value="">
      <p class="v57-delete-warning">Sertifikat terkait, jika ada, akan ikut dihapus dan tidak dapat diverifikasi kembali. Antrean notifikasi peserta yang belum dikirim akan dihentikan.</p>
      <div class="v54-field">
        <label for="v6511-admin-password">Kata sandi administrator</label>
        <input id="v6511-admin-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
      </div>
      <label class="v57-consent" for="v54-consent">
        <input id="v54-consent" name="konfirmasi_permanen" type="checkbox" value="1" required>
        <span>Saya menyetujui penghapusan permanen sesuai ketentuan arsip instansi.</span>
      </label>
      <div class="v54-modal-actions">
        <button type="button" id="v54-cancel">Batal</button>
        <button type="submit" class="v54-confirm" id="v54-submit" disabled>Hapus Permanen</button>
      </div>
    </form>
  </div>
</dialog>
<script>
(function () {
  'use strict';
  var modal = document.getElementById('v54-delete-modal');
  var form = document.getElementById('v54-delete-form');
  var nis = document.getElementById('v54-nis');
  var consent = document.getElementById('v54-consent');
  var submit = document.getElementById('v54-submit');
  var password = document.getElementById('v6511-admin-password');
  if (!modal || !form || !nis || !consent || !submit || !password || typeof modal.showModal !== 'function') return;

  function valid() {
    var ok = nis.value.trim() !== '' && consent.checked && password.value.length > 0 && form.getAttribute('action');
    submit.disabled = !ok;
    return !!ok;
  }
  function close() { modal.close(); }
  document.querySelectorAll('[data-v54-delete]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (button.disabled) return;
      var id = button.getAttribute('data-v54-nis') || '';
      var url = button.getAttribute('data-v54-url') || '';
      if (!id || !url) return;
      document.getElementById('v54-participant-name').textContent = button.getAttribute('data-v54-name') || 'Peserta';
      document.getElementById('v57-participant-nis').textContent = id;
      document.getElementById('v6511-delete-state').textContent = button.getAttribute('data-v54-state') || '—';
      nis.value = id;
      consent.checked = false;
      password.value = '';
      form.setAttribute('action', url);
      valid();
      modal.showModal();
      password.focus();
    });
  });
  consent.addEventListener('change', valid);
  password.addEventListener('input', valid);
  document.getElementById('v54-cancel').addEventListener('click', close);
  document.getElementById('v57-close').addEventListener('click', close);
  modal.addEventListener('click', function (event) { if (event.target === modal) close(); });
  modal.addEventListener('close', function () {
    consent.checked = false;
    password.value = '';
    nis.value = '';
    form.removeAttribute('action');
    valid();
  });
  form.addEventListener('submit', function (event) {
    if (!valid()) { event.preventDefault(); return; }
    submit.disabled = true;
  });
})();
</script>
<div class="activity-source-footer"><a class="activity-source-link" href="{{ route('admin.aktivitas', ['tab'=>'keamanan','q'=>'direset']) }}">Riwayat Reset Kata Sandi <span aria-hidden="true">→</span></a></div>
@endsection

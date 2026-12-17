@extends('layouts.dashboard')
@section('title', 'Aktivitas Sistem')
@section('content')
<style>
.activity-week-toolbar{margin-bottom:10px}
.activity-clean-button{color:#8a252d!important;border-color:#e6cdd0!important}.activity-clean-form{display:grid;gap:12px}.activity-clean-form label{font-size:12px;font-weight:650;color:#46586b}.activity-clean-form input:not([type=checkbox]),.activity-clean-form textarea{display:block;width:100%;box-sizing:border-box;margin-top:5px;border:1px solid #dbe1e8;border-radius:6px;padding:9px;font:inherit}.activity-clean-confirm{display:flex;align-items:flex-start;gap:8px;line-height:1.5}.activity-clean-form .activity-history-actions{margin-top:4px}.activity-archive-tools{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.activity-week-picker{display:flex;align-items:flex-end;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.activity-week-picker>div{display:flex;flex-direction:column;gap:5px;min-width:0;max-width:100%;flex:0 1 260px}
.activity-week-picker label{font-size:12px;color:#4c5e73;font-weight:650}
.activity-week-picker select{width:100%;min-width:0;box-sizing:border-box;height:38px;border:1px solid #dbe1e8;border-radius:6px;padding:6px 9px;background:#fff;color:#24364b;font-size:13px}
.activity-week-picker .btn{min-height:38px;font-size:12px}
@media(max-width:480px){.activity-week-picker>div{flex:1 1 160px}.activity-week-toolbar .activity-wa-switch{max-width:100%}}
</style>
<div class="page-heading"><div><h1>Aktivitas Sistem</h1></div></div>
<section class="panel activity-panel" aria-label="Aktivitas Sistem" data-per-page="{{ $entries->perPage() }}">
  <nav class="activity-tabs" aria-label="Kategori aktivitas">
    @foreach($tabs as $key => $label)
      <a href="{{ route('admin.aktivitas', ['tab' => $key, 'arsip' => $archive ? 'arsip' : 'aktif'] + $pageMode) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
  </nav>
  <div class="activity-wa-toolbar activity-week-toolbar">
    <nav class="activity-wa-switch" aria-label="Ruang riwayat">
      <a href="{{ route('admin.aktivitas', ['tab'=>$tab,'arsip'=>'aktif'] + $pageMode) }}" @if(!$archive) aria-current="page" @endif>Riwayat Aktif</a>
      <a href="{{ route('admin.aktivitas', ['tab'=>$tab,'arsip'=>'arsip'] + $pageMode) }}" @if($archive) aria-current="page" @endif>Arsip Mingguan</a>
    </nav>
    @if($tab === 'whatsapp')<a class="activity-source-link" href="{{ route('admin.whatsapp', ['tab'=>'manual']) }}">Kirim Pesan <span aria-hidden="true">→</span></a>@endif
  </div>
  @if($archive)
    <form class="activity-week-picker" method="get" action="{{ route('admin.aktivitas') }}">
      <input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="arsip" value="arsip">
      @if($pageMode)<input type="hidden" name="per_halaman" value="5">@endif
      <div><label for="act-week">Periode arsip</label><select id="act-week" name="pekan"><option value="semua" @selected($week === 'semua')>Semua pekan</option>@foreach($weeks as $w)<option value="{{ $w }}" @selected($week === $w)>{{ \Illuminate\Support\Carbon::parse($w)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($w)->addDays(6)->format('d/m/Y') }}</option>@endforeach</select></div>
      <button class="btn btn-outline" type="submit">Tampilkan</button>
    </form>
  @endif
  <form action="{{ route('admin.aktivitas') }}" method="get" class="activity-filter @if($tab === 'whatsapp') activity-filter-wa @endif">
    <input type="hidden" name="tab" value="{{ $tab }}">
    @if($pageMode)<input type="hidden" name="per_halaman" value="5">@endif
    <input type="hidden" name="arsip" value="{{ $archive ? 'arsip' : 'aktif' }}">
    @if($archive)<input type="hidden" name="pekan" value="{{ $week }}">@endif
    <div class="activity-search"><label for="act-q">Pencarian</label><input id="act-q" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ $tab === 'whatsapp' ? 'Penerima atau jenis pesan' : 'Aktivitas atau pelaksana' }}"></div>
    <div class="activity-mobile-filter-tools">
      <button type="submit" class="btn btn-outline activity-search-submit">Cari</button>
      <button type="button" class="btn btn-outline activity-filter-toggle" aria-expanded="false" aria-controls="act-start-group act-end-group act-status-group act-filter-actions{{ $tab === 'whatsapp' ? ' act-method-group' : '' }}">Filter @if($mulai || $sampai || $status || $method) ({{ (int)($mulai !== '') + (int)($sampai !== '') + (int)($status !== '') + (int)($method !== '') }})@endif <span aria-hidden="true" class="activity-chevron"></span></button>
    </div>
    <div class="activity-filter-extra" id="act-start-group"><label for="act-start">Dari tanggal</label><input id="act-start" type="date" name="mulai" value="{{ $mulai }}"></div>
    <div class="activity-filter-extra" id="act-end-group"><label for="act-end">Sampai tanggal</label><input id="act-end" type="date" name="sampai" value="{{ $sampai }}"></div>
    @if($tab === 'whatsapp')
      <div class="activity-filter-extra" id="act-method-group"><label for="act-method">Metode</label><select id="act-method" name="metode"><option value="">Semua metode</option><option value="manual" @selected($method === 'manual')>Manual</option><option value="otomatis" @selected($method === 'otomatis')>Otomatis</option></select></div>
    @endif
    <div class="activity-filter-extra" id="act-status-group"><label for="act-status">Status</label><select id="act-status" name="status"><option value="">Semua status</option>@foreach($statuses as $s)<option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="activity-filter-actions activity-filter-extra" id="act-filter-actions"><button class="btn btn-red" type="submit">Terapkan</button><a class="btn btn-outline" href="{{ route('admin.aktivitas', ['tab'=>$tab,'arsip'=>$archive?'arsip':'aktif'] + ($archive ? ['pekan'=>$week] : []) + $pageMode) }}">Reset</a></div>
  </form>
  <div class="activity-list-heading" id="activity-list" tabindex="-1">
    <div><h2>{{ $tab === 'whatsapp' ? ($archive ? 'Arsip Pengiriman' : 'Daftar Pengiriman') : ($archive ? 'Arsip '.$tabs[$tab] : $tabs[$tab]) }}</h2><span class="activity-count">{{ number_format($entries->total(), 0, ',', '.') }} {{ $tab === 'whatsapp' ? 'pengiriman' : 'aktivitas' }}</span></div>
    <div class="activity-history-actions">
      @if($tab === 'whatsapp' && $entries->count())<button type="button" class="btn btn-outline" id="act-wa-refresh">Perbarui Status</button>@endif
      @if($archive && $entries->total())<a class="btn btn-outline" href="{{ route('admin.aktivitas', ['tab'=>$tab,'arsip'=>'arsip','pekan'=>$week,'q'=>$search,'mulai'=>$mulai,'sampai'=>$sampai,'status'=>$status,'metode'=>$method,'unduh'=>'xlsx'] + $pageMode) }}">Unduh Excel</a>@endif
      @if($archive && $week !== 'semua' && $entries->total())<button type="button" class="btn btn-outline activity-clean-button" id="act-clean-open">Hapus Arsip</button>@endif
    </div>
  </div>
  @if($archive && $week !== 'semua' && $entries->total())
    <dialog class="activity-confirm-dialog" id="act-clean-dialog" aria-labelledby="act-clean-title">
      <h2 id="act-clean-title">Hapus arsip periode ini?</h2>
      <p>{{ $tabs[$tab] }} · {{ \Illuminate\Support\Carbon::parse($week)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($week)->addDays(6)->format('d/m/Y') }}</p>
      <p>Seluruh riwayat yang memenuhi syarat pada kategori dan pekan ini akan dihapus permanen, termasuk data di luar filter. Unduh Excel terlebih dahulu jika diperlukan. Antrean yang belum selesai tetap dilindungi.</p>
      <form class="activity-clean-form" method="post" action="{{ route('admin.aktivitas.bersihkan') }}">
        @csrf
        <input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="pekan" value="{{ $week }}">
        <label>Alasan<textarea name="alasan" rows="2" maxlength="100" minlength="5" required></textarea></label>
        <label>Kata sandi administrator<input type="password" name="password" autocomplete="current-password" maxlength="255" required></label>
        <label class="activity-clean-confirm"><input type="checkbox" name="konfirmasi" value="1" required> Saya berwenang menghapus arsip ini sesuai kebijakan retensi instansi dan memahami bahwa tindakan tidak dapat dibatalkan.</label>
        <div class="activity-history-actions"><button type="button" class="btn btn-outline" id="act-clean-cancel">Batal</button><button class="btn btn-red" type="submit">Hapus Permanen</button></div>
      </form>
    </dialog>
    <script>
    (() => {
      const dialog = document.getElementById('act-clean-dialog');
      document.getElementById('act-clean-open').addEventListener('click', () => dialog.showModal());
      document.getElementById('act-clean-cancel').addEventListener('click', () => dialog.close());
      dialog.addEventListener('close', () => { dialog.querySelector('input[type=password]').value = ''; });
    })();
    </script>
  @endif
  @if($tab === 'whatsapp')<p class="activity-receipt-notice" id="act-wa-notice" role="status" hidden></p>@endif
  <div class="activity-table-wrap" @if($tab === 'whatsapp') id="act-wa-history" data-receipt-url="{{ route('admin.whatsapp.receipts') }}" data-archive="{{ $archive ? '1' : '0' }}" data-status-filter="{{ $status }}" @endif>
    <table class="activity-table @if($tab === 'whatsapp') activity-table-wa @endif">
      <thead><tr><th scope="col">Waktu</th><th scope="col">{{ $tab === 'whatsapp' ? 'Jenis Pesan' : 'Aktivitas' }}</th><th scope="col">{{ $tab === 'whatsapp' ? 'Metode' : 'Pelaksana' }}</th><th scope="col">{{ $tab === 'whatsapp' ? 'Penerima' : 'Objek' }}</th><th scope="col">Status</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
          @php
            $receipt = null;
            if ($tab === 'whatsapp') {
                [$receiptLabel, $receiptClass, $receiptIcon] = \App\Services\WahaReceipt::display((string)$entry->wa_status, $entry->wa_ack === null ? null : (int)$entry->wa_ack);
                $receipt = ['label' => $receiptLabel, 'class' => $receiptClass, 'icon' => $receiptIcon, 'reason' => in_array($entry->wa_status, ['gagal','dilewati'], true) ? \App\Http\Controllers\AdminWhatsAppController::publicDeliveryReason((string)$entry->wa_status, (string)$entry->wa_reason) : ''];
            }
            $label = $receipt['label'] ?? $entry->status;
            $detailId = 'act-detail-'.($loop->index + 1);
          @endphp
          <tr>
            <td data-label="Waktu" class="activity-time"><div><span>{{ \Illuminate\Support\Carbon::parse($entry->waktu)->format('d/m/Y') }}</span><small>{{ \Illuminate\Support\Carbon::parse($entry->waktu)->format('H:i:s') }} WIB</small></div></td>
            <td data-label="{{ $tab === 'whatsapp' ? 'Jenis Pesan' : 'Aktivitas' }}" class="activity-action"><span class="activity-action-text">{{ $entry->aksi }}</span><button type="button" class="activity-row-toggle" aria-expanded="false" aria-controls="{{ $detailId }}-actor {{ $detailId }}-object{{ $receipt ? ' '.$detailId.'-reason' : '' }}"><span>{{ $entry->aksi }}</span><span class="activity-chevron" aria-hidden="true"></span></button></td>
            <td class="activity-detail-cell" id="{{ $detailId }}-actor" data-label="{{ $tab === 'whatsapp' ? 'Metode' : 'Pelaksana' }}">{{ $tab === 'whatsapp' ? ucfirst($entry->metode) : $entry->pelaksana }}</td>
            <td class="activity-detail-cell" id="{{ $detailId }}-object" data-label="{{ $tab === 'whatsapp' ? 'Penerima' : 'Objek' }}">{{ $entry->objek }}</td>
            <td data-label="Status"><div><span @if($receipt) data-receipt-key="{{ $entry->sumber.'-'.$entry->id }}" @endif class="activity-status @if(in_array($label,['Berhasil','Terkirim','Diterima','Dibaca'],true)) is-ok @elseif(in_array($label,['Gagal','Ditolak'],true)) is-error @elseif(in_array($label,['Perlu perhatian','Menunggu','Belum terkonfirmasi','Dalam antrean','Sedang diproses','Dilewati','Arsip uji','Tidak diketahui'],true)) is-pending @endif">{{ $label }}</span>@if($receipt)<small id="{{ $detailId }}-reason" class="activity-receipt-reason" @if($receipt['reason']==='') hidden @endif>{{ $receipt['reason'] }}</small>@endif</div></td>
          </tr>
        @empty
          <tr class="activity-empty"><td colspan="5">{{ $search || $mulai || $sampai || $status || $method ? 'Tidak ada aktivitas sesuai filter.' : ($tab === 'whatsapp' ? ($archive ? 'Belum ada arsip pengiriman.' : 'Belum ada riwayat pengiriman.') : ($archive ? 'Belum ada arsip aktivitas.' : 'Belum ada aktivitas tercatat.')) }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($entries->total() > 0)
    <footer class="activity-footer">
      <span>{{ $entries->firstItem() ?? 0 }}–{{ $entries->lastItem() ?? 0 }} dari {{ $entries->total() }}</span>
      @if($entries->hasPages())
        <nav class="activity-pagination" aria-label="Halaman aktivitas">
          @if($entries->previousPageUrl())<a href="{{ $entries->previousPageUrl() }}" aria-label="Halaman sebelumnya">‹</a>@else<span aria-disabled="true">‹</span>@endif
          @if($entries->perPage() === 5)
            @php($firstPage = max(1, min($entries->currentPage() - 1, $entries->lastPage() - 2)))
            @for($p = $firstPage; $p <= min($entries->lastPage(), $firstPage + 2); $p++)
              @if($p === $entries->currentPage())<span aria-current="page" class="activity-page-active">{{ $p }}</span>@else<a href="{{ $entries->url($p) }}" aria-label="Halaman {{ $p }}">{{ $p }}</a>@endif
            @endfor
          @else<span class="activity-page">{{ $entries->currentPage() }} / {{ $entries->lastPage() }}</span>@endif
          @if($entries->nextPageUrl())<a href="{{ $entries->nextPageUrl() }}" aria-label="Halaman berikutnya">›</a>@else<span aria-disabled="true">›</span>@endif
        </nav>
      @endif
    </footer>
  @endif
</section>
<script src="{{ asset('js/simpkl-activity-mobile.js') }}?v=6913" defer></script>
@if($tab === 'whatsapp')<script src="{{ asset('js/simpkl-activity-receipts.js') }}?v=6911" defer></script>@endif
@endsection

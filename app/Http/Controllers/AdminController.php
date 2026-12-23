<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\PengajuanIzin;
use App\Models\PengajuanMagang;
use App\Models\User;
use App\Models\WhatsAppLog;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard(Request $request, \App\Services\MonitoringAbsensiService $monitorService)
    {
        
        $jenisFilter = $request->query('jenis');
        if (!in_array($jenisFilter, ['Magang', 'PKL'], true)) $jenisFilter = null;

        $monitor = $monitorService->ringkasan(today()->toDateString());
        $daftarMonitor = Absensi::with('user.pengajuan')->whereDate('tanggal', today())->latest()->limit(6)->get();

        $tanggalHariIni = today()->toDateString();
        $periodeAktif = User::where('role', 'peserta')
            ->whereHas('pengajuan', fn ($q) => $q->whereDate('tanggal_selesai', '>=', $tanggalHariIni));
        $periodeSelesai = User::where('role', 'peserta')
            ->whereHas('pengajuan', fn ($q) => $q->whereDate('tanggal_selesai', '<', $tanggalHariIni));

        return view('admin.dashboard', [
            'monitor' => $monitor, 'daftarMonitor' => $daftarMonitor,
            'periodeAktif' => (clone $periodeAktif)->count(),
            'periodeSelesai' => $periodeSelesai->count(),
            'magangPeriodeAktif' => (clone $periodeAktif)->whereHas('pengajuan', fn ($q) => $q->where('jenis', 'Magang'))->count(),
            'pklPeriodeAktif' => (clone $periodeAktif)->whereHas('pengajuan', fn ($q) => $q->where('jenis', 'PKL'))->count(),
            'total' => PengajuanMagang::count(),
            'menunggu' => PengajuanMagang::where('status', 'menunggu')->count(),
            'izinMenunggu' => PengajuanIzin::where('status', 'menunggu')->count(),
            'sertifikatMenunggu' => \App\Models\SertifikatPengajuan::where('status', 'diajukan')->count(),
            'diterima' => PengajuanMagang::where('status', 'diterima')->count(),
            'pesertaAktif' => User::where('role', 'peserta')->where('is_active', true)->count(),
            'absenHariIni' => Absensi::whereDate('tanggal', today())->whereNotNull('jam_masuk')->count(),
            'magangTotal' => PengajuanMagang::where('jenis', 'Magang')->count(),
            'pklTotal' => PengajuanMagang::where('jenis', 'PKL')->count(),
            'jenisFilter' => $jenisFilter,
            'terbaru' => PengajuanMagang::when($jenisFilter, fn ($q) => $q->where('jenis', $jenisFilter))
                ->latest()->limit(5)->get(),
        ]);
    }

    public function pengajuan(Request $request)
    {
        $filter = $request->query('status');
        $list = PengajuanMagang::withExists('completedRevisions')->when(in_array($filter, ['menunggu', 'revisi', 'diterima', 'ditolak']), fn ($q) => $q->where('status', $filter))
            ->latest()->paginate(\App\Services\ResponsiveList::size($request, 12))->withQueryString()->appends(\App\Services\ResponsiveList::query($request));
        return view('admin.pengajuan-index', compact('list', 'filter'));
    }

    public function detail(PengajuanMagang $pengajuan)
    {
        $pengajuan->load(['user', 'whatsappLogs' => fn($q) => $q->latest()->limit(5)]);
        return view('admin.pengajuan-show', compact('pengajuan'));
    }

    public function download(Request $request, PengajuanMagang $pengajuan)
    {
        \App\Services\PrivateDocument::requireFile($pengajuan->surat_pengantar, 'surat-pengantar');
        $disk = Storage::disk('local');
        $filename = 'surat-'.$pengajuan->kode.'.pdf';
        if ($request->query('preview') === '1') {
            return $disk->response($pengajuan->surat_pengantar, $filename, [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
            ], 'inline');
        }
        return $disk->download($pengajuan->surat_pengantar, $filename, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function decide(Request $request, PengajuanMagang $pengajuan, WhatsAppService $wa)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['diterima', 'ditolak', 'revisi'])],
            'catatan_admin' => ['required_if:status,ditolak', 'nullable', 'string', 'max:1500'],
            'revision_fields' => ['required_if:status,revisi','exclude_unless:status,revisi','array','min:1'],
            'revision_fields.*' => ['string','distinct',Rule::in(array_keys(\App\Services\SimpklDirectRevision::LABELS))],
        ]);
        if ($data['status']==='diterima' && $pengajuan->consent_at) {
            $waSetting=\App\Models\WhatsAppSetting::active();
            if ($waSetting->enabled && \App\Models\WhatsAppNotificationRule::isAllowed('diterima')
                && !\App\Services\SimpklPortalUrl::base($waSetting->public_url)) {
                return back()->with('error','Minta pengelola server mengatur alamat HTTPS SIMPKL sebelum menyetujui pengajuan.');
            }
        }
        if ($data['status']==='revisi' && !\App\Services\SimpklDirectRevision::base(\App\Models\WhatsAppSetting::active()->public_url)) return back()->with('error','Minta pengelola server mengatur alamat HTTPS SIMPKL sebelum meminta revisi.');
        $decision = function () use ($pengajuan, $data, $request) {
            $locked = PengajuanMagang::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->status, ['menunggu', 'revisi'], true)) return false;
            if ($data['status'] === 'diterima') {
                if ($locked->user()->exists() || \App\Services\ParticipantIdentity::conflicts((string) $locked->nis_nim, (int) $locked->id, true)) {
                    return 'duplicate_nis_nim';
                }
                if (!\App\Services\ParticipantIdentity::valid($locked->jenis, (string) $locked->nis_nim)) return 'invalid_nis_nim';
            }
            $locked->update([
                'status' => $data['status'],
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'reviewed_at' => now(), 'reviewed_by' => $request->user()->id,
            ]);
            if ($data['status']==='revisi') {
                \App\Services\SimpklDirectRevision::issue($locked,$data['revision_fields'],(string)($data['catatan_admin'] ?? ''));
            } else {
                \App\Services\SimpklDirectRevision::revoke($locked);
            }
            if ($data['status'] === 'diterima') {
                User::create([
                    'name' => $locked->nama,
                    'username' => 'pkl'.str_pad((string)$locked->id, 5, '0', STR_PAD_LEFT),
                    'email' => $locked->email && !User::where('email', $locked->email)->exists() ? $locked->email : null,
                    'password' => Str::random(48),
                    'role' => 'peserta', 'is_active' => false,
                    'pengajuan_id' => $locked->id,
                ] + User::newActivationToken());
            }
            return true;
        };
        $changed = $data['status'] === 'diterima'
            ? \App\Services\ApprovalLock::run(DB::connection(), $decision)
            : DB::transaction($decision);
        if ($changed === 'approval_busy') {
            return back()->with('error', 'Persetujuan lain sedang diproses. Periksa status pengajuan sebelum mencoba kembali.');
        }
        if ($changed === 'invalid_nis_nim') {
            return back()->with('error', 'Nomor induk belum sesuai ketentuan. Minta revisi NIM atau NISN sebelum menerima pengajuan.');
        }
        if ($changed === 'duplicate_nis_nim') {
            return back()->with('error', 'NIM/NISN ini sudah terdaftar pada akun peserta yang diterima. Periksa Data Peserta sebelum menerima pengajuan.');
        }
        if (!$changed) return back()->with('error', 'Pengajuan sudah memiliki keputusan final.');
        try {
            $pengajuan->refresh();
            $log = $wa->sendDecision($pengajuan);
            $message = 'Keputusan berhasil disimpan. Status WA: '.str_replace('_',' ', $log->status).'.';
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Notifikasi keputusan belum dapat dipastikan.', ['pengajuan_id' => $pengajuan->id, 'jenis' => get_class($e)]);
            $message = 'Keputusan berhasil disimpan. Status pengiriman WhatsApp belum dapat dipastikan. Periksa riwayat sebelum mengirim ulang.';
        }
        return redirect()->route('admin.pengajuan.show', $pengajuan)->with('success', $message);
    }

    public function renewActivation(Request $request, PengajuanMagang $pengajuan)
    {
        $request->validate(['renew_activation' => ['accepted']]);
        $updated = DB::transaction(function () use ($pengajuan) {
            $application = PengajuanMagang::whereKey($pengajuan->getKey())->lockForUpdate()->firstOrFail();
            if ($application->status !== 'diterima') return false;
            $participant = $application->user()->where('role', 'peserta')
                ->where('is_active', false)->whereNull('activated_at')
                ->whereNull('manual_deactivated_at')->lockForUpdate()->first();
            if (!$participant) return false;
            $participant->fill(User::newActivationToken())->saveOrFail();
            return true;
        });
        if (!$updated) return back()->with('error', 'Hanya akun peserta yang menunggu aktivasi dapat menerima tautan baru.');
        \App\Services\SimpklActivity::record('keamanan', 'Tautan aktivasi diperbarui', $request->user(), 'Pengajuan #'.$pengajuan->getKey());
        return redirect()->route('admin.pengajuan.show', $pengajuan)
            ->with('success', 'Tautan lama dibatalkan. Tautan baru belum dikirim. Periksa alamat portal sebelum membagikannya.');
    }

    public function resend(PengajuanMagang $pengajuan, WhatsAppService $wa)
    {
        abort_unless(in_array($pengajuan->status, ['diterima', 'ditolak', 'revisi'], true), 422);
        if ($pengajuan->status === 'diterima') {
            $ready = DB::transaction(function () use ($pengajuan) {
                $user = $pengajuan->user()->lockForUpdate()->first();
                if (!$user || $user->is_active || $user->activated_at || $user->manual_deactivated_at) return false;
                if (!$user->activation_hash || !$user->activation_token || !$user->activation_expires_at || $user->activation_expires_at->isPast()) {
                    $user->update(User::newActivationToken());
                }
                return true;
            });
            if (!$ready) return back()->with('error', 'Akun sudah aktif atau tidak tersedia untuk aktivasi ulang.');
        }
        try {
            $log = $wa->sendDecision($pengajuan->fresh());
            return back()->with('success', 'Percobaan notifikasi WA: '.\App\Services\WahaReceipt::display($log->status, $log->waha_ack === null ? null : (int) $log->waha_ack)[0]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Pengiriman ulang notifikasi belum dapat dipastikan.', ['pengajuan_id'=>$pengajuan->id,'jenis'=>get_class($e)]);
            return back()->with('error', 'Status pengiriman belum dapat dipastikan. Periksa riwayat sebelum mengirim ulang.');
        }
    }

    public function peserta()
    {
        
        /* Tanggal akhir masih aktif sampai akhir hari; berganti Selesai esok harinya. */
        /* Ini status PERIODE, berbeda dengan is_active (aktivasi akun). */
        $tanggalHariIni = today()->toDateString();
        $statusPeserta = request()->query('status') === 'selesai' ? 'selesai' : 'aktif';
        $operatorTanggal = $statusPeserta === 'selesai' ? '<' : '>=';

        $jumlahAktif = User::where('role', 'peserta')
            ->whereHas('pengajuan', fn ($q) => $q->whereDate('tanggal_selesai', '>=', $tanggalHariIni))->count();
        $jumlahSelesai = User::where('role', 'peserta')
            ->whereHas('pengajuan', fn ($q) => $q->whereDate('tanggal_selesai', '<', $tanggalHariIni))->count();

        $magangList = User::with('pengajuan')->where('role', 'peserta')
            ->whereHas('pengajuan', fn ($q) => $q->where('jenis', 'Magang')
                ->whereDate('tanggal_selesai', $operatorTanggal, $tanggalHariIni))
            ->latest()->paginate(12, ['*'], 'magang_page')->withQueryString();
        $pklList = User::with('pengajuan')->where('role', 'peserta')
            ->whereHas('pengajuan', fn ($q) => $q->where('jenis', 'PKL')
                ->whereDate('tanggal_selesai', $operatorTanggal, $tanggalHariIni))
            ->latest()->paginate(12, ['*'], 'pkl_page')->withQueryString();
        $resetLogs = DB::table('password_reset_logs as r')
            ->join('users as peserta', 'peserta.id', '=', 'r.peserta_id')
            ->join('users as admin', 'admin.id', '=', 'r.admin_id')
            ->leftJoin('pengajuan_magang as p', 'p.id', '=', 'peserta.pengajuan_id')
            ->select('peserta.name as peserta_name', 'p.nis_nim', 'admin.name as admin_name', 'r.created_at')
            ->orderByDesc('r.id')->limit(8)->get();
        return view('admin.peserta', compact('magangList', 'pklList', 'resetLogs', 'statusPeserta', 'jumlahAktif', 'jumlahSelesai'));
    }

    public function absensi(Request $request, \App\Services\AdminDailyAttendanceService $service)
    {
        $conditions = ['semua' => 'Semua peserta', 'tepat_waktu' => 'Hadir (masuk normal)', 'hadir' => 'Seluruh kehadiran', 'terlambat' => 'Terlambat', 'izin_sakit' => 'Izin / Sakit', 'belum_masuk' => 'Belum Absen Masuk', 'lupa' => 'Lupa Absen Masuk', 'pulang_awal' => 'Pulang Sebelum Waktu', 'belum_pulang' => 'Belum Pulang', 'tidak_hadir' => 'Alpa', 'menunggu' => 'Menunggu Izin', 'lupa_pulang' => 'Lupa Absen Pulang'];
        $sources = ['semua'=>'Semua Jadwal','umum'=>'Global','hari_khusus'=>'Hari Khusus','individu'=>'Individu','tanggal_khusus'=>'Hari Kerja Khusus','unknown'=>'Tidak Tercatat'];
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'kondisi' => ['nullable', Rule::in(array_keys($conditions))],
            'jenis' => ['nullable', Rule::in(['semua', 'Magang', 'PKL'])],
            'cari' => ['nullable', 'string', 'max:100'],
            'ekspor' => ['nullable', Rule::in(['csv', 'xlsx'])],
            'sumber' => ['nullable', Rule::in(array_keys($sources))],
        ]);
        $tanggal = $validated['tanggal'] ?? today()->toDateString();
        $kondisi = $validated['kondisi'] ?? 'semua';
        $jenis = $validated['jenis'] ?? 'semua';
        $cari = trim($validated['cari'] ?? '');
        $sumber = $validated['sumber'] ?? 'semua';
        $monitor = $service->data($tanggal, $jenis, $cari, $sumber);
        $rows = $monitor['rows']->filter(fn ($r) => $kondisi === 'semua' || in_array($kondisi, $r['conditions'], true))->values();
        $filters = compact('tanggal', 'kondisi', 'jenis', 'cari', 'sumber');
        if (($validated['ekspor'] ?? null) === 'xlsx') {
            $data = (function () use ($rows, $tanggal) {
                foreach ($rows as $r) {
                    $u = $r['u']; $a = $r['a']; $p = $u->pengajuan;
                    yield [$tanggal, $u->name, (string) ($p?->nis_nim ?? ''), $p?->jenis, $p?->instansi_pendidikan,
                        $a?->jam_masuk?->format('H:i'), $r['schedule']['target'], $a?->jam_pulang?->format('H:i'),
                        $a?->menit_terlambat, $a?->menit_kurang, $r['schedule']['target'] ? ($r['schedule']['compensation'] > 0 ? 'Ya' : 'Tidak') : '',
                        $r['status'], ($r['report'] ? $r['report']->laporan_kegiatan : $a?->laporan_kegiatan), $r['scheduled'] ? 'Ya' : 'Tidak', $r['schedule']['label'], $r['schedule']['start'], $r['schedule']['normal'], $r['schedule']['estimated'] ? 'Perkiraan' : ($r['schedule']['target'] ? 'Tercatat' : ''), in_array('lupa_pulang', $r['conditions'], true) ? 'Lupa Absen Pulang' : (in_array('belum_pulang', $r['conditions'], true) ? 'Belum Pulang' : ''), $r['report_status']];
                }
            })();
            $scope = 'Tanggal: '.\Carbon\Carbon::parse($tanggal)->format('d/m/Y').' | Kegiatan: '.($jenis === 'semua' ? 'Semua' : $jenis)
                .' | Jadwal: '.$sources[$sumber].' | Status: '.$conditions[$kondisi].($cari !== '' ? ' | Pencarian: '.$cari : '');
            return \App\Services\OperasionalXlsx::download(
                'Absensi Harian - '.\Carbon\Carbon::parse($tanggal)->format('d-m-Y'), 'Absensi Harian', 'REKAP ABSENSI HARIAN',
                ['No.', 'Tanggal', 'Nama Peserta', 'NIM/NISN', 'Kegiatan', 'Asal Instansi', 'Jam Masuk', 'Target Pulang', 'Jam Pulang', 'Terlambat (menit)', 'Kurang Waktu (menit)', 'Kompensasi', 'Status', 'Laporan Kegiatan', 'Terjadwal', 'Jenis Jadwal', 'Jadwal Masuk', 'Pulang Normal', 'Dasar Target', 'Status Pulang', 'Status Laporan'],
                $data, [6,15,28,23,12,30,13,14,13,13,14,13,25,46,12,18,15,15,16,23,19], $scope, [1], [9,10], [12], [3]
            );
        }
        if (($validated['ekspor'] ?? null) === 'csv') {
            return response()->streamDownload(function () use ($rows, $tanggal) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Tanggal', 'Nama', 'NIM/NISN', 'Kegiatan', 'Instansi', 'Jam Masuk', 'Target Pulang', 'Jam Pulang', 'Terlambat (menit)', 'Kurang Waktu (menit)', 'Kompensasi', 'Status', 'Laporan', 'Terjadwal', 'Jenis Jadwal', 'Jadwal Masuk', 'Pulang Normal', 'Dasar Target', 'Status Pulang', 'Status Laporan'], ';', '"', '');
                foreach ($rows as $r) {
                    $u = $r['u']; $a = $r['a']; $p = $u->pengajuan;
                    fputcsv($out, array_map([\App\Services\AdminDailyAttendanceService::class, 'csv'], [$tanggal, $u->name, $p?->nis_nim, $p?->jenis, $p?->instansi_pendidikan, $a?->jam_masuk?->format('H:i'), $r['schedule']['target'], $a?->jam_pulang?->format('H:i'), $a?->menit_terlambat, $a?->menit_kurang, $r['schedule']['target'] ? ($r['schedule']['compensation'] > 0 ? 'Ya' : 'Tidak') : '', $r['status'], ($r['report'] ? $r['report']->laporan_kegiatan : $a?->laporan_kegiatan), $r['scheduled'] ? 'Ya' : 'Tidak', $r['schedule']['label'], $r['schedule']['start'], $r['schedule']['normal'], $r['schedule']['estimated'] ? 'Perkiraan' : ($r['schedule']['target'] ? 'Tercatat' : ''), in_array('lupa_pulang', $r['conditions'], true) ? 'Lupa Absen Pulang' : (in_array('belum_pulang', $r['conditions'], true) ? 'Belum Pulang' : ''), $r['report_status']]), ';', '"', '');
                }
                fclose($out);
            }, 'absensi-simpkl-'.$tanggal.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }
        $perPage = \App\Services\ResponsiveList::size($request, 30);
        $page = min(max(1, (int) ceil($rows->count() / $perPage)), max(1, \Illuminate\Pagination\Paginator::resolveCurrentPage()));
        $list = new \Illuminate\Pagination\LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, ['path' => $request->url(), 'query' => $filters + \App\Services\ResponsiveList::query($request)]);
        return view('admin.absensi', compact('list', 'tanggal', 'kondisi', 'jenis', 'cari', 'monitor', 'conditions', 'filters', 'sumber', 'sources'));
    }
    public function fotoAbsenMasuk(Absensi $absensi)
    {
        $mime = \App\Services\PrivateDocument::requireFile($absensi->foto_masuk, 'absensi-masuk');
        
        return Storage::disk('local')->response($absensi->foto_masuk, 'foto-masuk.'.pathinfo($absensi->foto_masuk, PATHINFO_EXTENSION), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ], 'inline');
    }

    public function fotoLaporanHarian(\App\Models\LaporanHarian $laporan)
    {
        return \App\Services\DailyReportPhoto::response($laporan);
    }

    public function fotoKegiatan(Absensi $absensi)
    {
        $mime = \App\Services\PrivateDocument::requireFile($absensi->foto_kegiatan, 'laporan-kegiatan');
        return Storage::disk('local')->response($absensi->foto_kegiatan, 'foto-kegiatan.'.pathinfo($absensi->foto_kegiatan, PATHINFO_EXTENSION), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ], 'inline');
    }

    public function laporan(Request $request)
    {
        $start = $request->query('mulai', now()->startOfMonth()->toDateString());
        $end = $request->query('selesai', today()->toDateString());
        validator(['mulai' => $start, 'selesai' => $end], [
            'mulai' => 'required|date', 'selesai' => 'required|date|after_or_equal:mulai',
        ])->validate();
        $list = Absensi::with('user.pengajuan')->whereBetween('tanggal', [$start, $end])
            ->orderBy('tanggal')->orderBy('user_id')->get();
        return view('admin.laporan', compact('list', 'start', 'end'));
    }

    public function export(Request $request)
    {
        $data = $request->validate(['mulai' => 'required|date', 'selesai' => 'required|date|after_or_equal:mulai']);
        $list = Absensi::with('user.pengajuan')->whereBetween('tanggal', [$data['mulai'], $data['selesai']])
            ->orderBy('tanggal')->orderBy('user_id')->get();
        return response()->streamDownload(function () use ($list) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal','Nama Peserta','Jenis','Sekolah/Kampus','Masuk Aktual','Pulang Aktual','Jadwal Masuk','Jadwal Pulang','Pulang Wajib','Terlambat Menit','Kurang Waktu Menit','Kompensasi','Status','Keterangan'], ';');
            foreach ($list as $a) fputcsv($out, [
                $a->tanggal->format('Y-m-d'), $a->user?->name,
                $a->user?->pengajuan?->jenis, $a->user?->pengajuan?->instansi_pendidikan,
                $a->jam_masuk?->format('H:i:s'), $a->jam_pulang?->format('H:i:s'),
                $a->jadwal_masuk, $a->jadwal_pulang, $a->pulang_wajib_pada?->format('Y-m-d H:i:s'),
                $a->menit_terlambat, $a->menit_kurang,
                $a->kompensasi_diterapkan ? 'Ya' : 'Tidak', $a->status, $a->keterangan,
            ], ';');
            fclose($out);
        }, 'laporan-simpkl-'.$data['mulai'].'-'.$data['selesai'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function whatsapp()
    {
        $list = WhatsAppLog::with('pengajuan')->latest()->paginate(20);
        return view('admin.whatsapp', compact('list'));
    }
}

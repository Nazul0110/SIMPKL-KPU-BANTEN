<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\LaporanHarian;
use App\Services\DailyReportWorkflow;
use App\Services\CheckoutPolicy;
use App\Models\PengajuanIzin;
use App\Services\JadwalAbsensiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PesertaController extends Controller
{
    public function dashboard(Request $request, JadwalAbsensiService $jadwal)
    {
        $user = $request->user()->load('pengajuan');
        $today = Absensi::where('user_id', $user->id)->whereDate('tanggal', today())->first();
        $hariKerja = \App\Services\WorkCalendar::isWorkday(today('Asia/Jakarta'));
        $aturan = $hariKerja && $user->pengajuan && (!$user->pengajuan->mulai_digital || today()->gte($user->pengajuan->mulaiPencatatan())) ? $jadwal->aturan($user, today()) : null;
        $permohonanHariIni = PengajuanIzin::where('user_id', $user->id)->whereDate('tanggal', today())->first();
        $clock = now();
        $targetPulang = null;
        $jamPulang = $today?->jadwal_pulang ?? ($aturan['pulang'] ?? null);
        if ($hariKerja && $aturan && $today?->jam_masuk && !$today->jam_pulang) {
            $snapshot = $today->pulang_wajib_pada ? null : $jadwal->snapshotMasuk($user, $today->jam_masuk);
            $targetPulang = $today->pulang_wajib_pada ?? $snapshot['pulang_wajib_pada'];
            $jamPulang = $today->jadwal_pulang ?? ($snapshot['jadwal_pulang'] ?? $jamPulang);
        } elseif (!$today && $aturan) {
            $targetPulang = $jadwal->snapshotLupa($user, $clock)['pulang_wajib_pada'];
        }
        $checkoutOpening = $hariKerja ? $jadwal->checkoutOpening($clock, $jamPulang) : null;
        $pembukaanMasuk = $aturan ? $jadwal->pembukaanMasuk($aturan, $clock) : null;
        $batasMasuk = $aturan ? $jadwal->batasMasuk($aturan, $clock) : null;

        $liburHariIni = !$hariKerja ? DB::table('hari_libur_simpkl')->where('tanggal',today('Asia/Jakarta')->toDateString())->first() : null;
        $report = DailyReportWorkflow::report($user->id, today()->toDateString());
        $reportOpening = DailyReportWorkflow::opening();
        return view('peserta.dashboard', compact('hariKerja', 'report', 'reportOpening', 'user', 'today', 'aturan', 'permohonanHariIni', 'liburHariIni', 'targetPulang', 'checkoutOpening', 'pembukaanMasuk', 'batasMasuk', 'clock'));
    }

    private function canAttend(Request $request): void
    {
        $p = $request->user()->pengajuan;
        abort_unless($request->user()->is_active && $p && $p->status === 'diterima', 403);
        if (!today()->betweenIncluded($p->mulaiPencatatan(), $p->tanggal_selesai)) {
            abort(422, 'Absensi hanya dapat dilakukan selama periode Magang/PKL.');
        }
        
        if (!\App\Services\WorkCalendar::isWorkday(today('Asia/Jakarta'))) {
            abort(422, 'Hari ini libur. Absensi dan pengajuan izin tidak diperlukan.');
        }
    }

    public function masuk(Request $request, JadwalAbsensiService $jadwal)
    {
        $this->canAttend($request);
        $request->validate([
            'foto_masuk' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp',
                'max:2048', 'dimensions:min_width=120,min_height=120,max_width=2048,max_height=2048'],
        ], [
            'foto_masuk.required' => 'Foto selfie wajib diambil saat absen masuk.',
            'foto_masuk.image' => 'Foto tidak valid. Ambil ulang foto selfie.',
            'foto_masuk.max' => 'Ukuran foto maksimal 2 MB.',
            'foto_masuk.dimensions' => 'Resolusi foto tidak sesuai. Buka kembali kamera dan ambil foto baru.',
        ]);
        $user = $request->user()->load('pengajuan');
        $geo = $request->attributes->get('simpkl_geolokasi');
        $now = now();
        $aturan = $jadwal->aturan($user, $now);
        if ($now->lessThan($jadwal->pembukaanMasuk($aturan, $now))) {
            return back()->with('error', 'Absen Masuk dibuka pukul '.$aturan['buka'].' WIB.');
        }
        if ($now->greaterThan($jadwal->batasMasuk($aturan, $now))) {
            return back()->with('error', 'Batas Absen Masuk berakhir pukul '.$aturan['batas'].'. Anda tetap dapat Absen Pulang sebagai Lupa Absen Masuk.');
        }

        \App\Services\AttendanceFaceCheck::validate($request->file('foto_masuk'), 'foto_masuk');
        $path = $request->file('foto_masuk')->store('absensi-masuk', 'local');
        if (!$path) return back()->with('error', 'Foto gagal disimpan. Silakan coba lagi.');
        try {
            $created = DB::transaction(function () use ($user, $now, $jadwal, $path, $geo) {
                $jadwal->lockSettings();
                DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
                if (Absensi::where('user_id', $user->id)->whereDate('tanggal', $now->toDateString())->exists()) return false;
                if (PengajuanIzin::where('user_id', $user->id)->whereDate('tanggal', $now->toDateString())
                    ->where('status', 'menunggu')->exists()) return false;
                $aturanAktual = $jadwal->aturan($user, $now);
                if ($now->lessThan($jadwal->pembukaanMasuk($aturanAktual, $now))) return 'belum_buka';
                if ($now->greaterThan($jadwal->batasMasuk($aturanAktual, $now))) return 'batas';
                $snapshot = $jadwal->snapshotMasuk($user, $now);
                Absensi::create([
                    'user_id' => $user->id, 'tanggal' => $now->toDateString(), 'jam_masuk' => $now,
                    'foto_masuk' => $path,
                    'geo_masuk_latitude' => $geo['latitude'], 'geo_masuk_longitude' => $geo['longitude'],
                    'geo_masuk_akurasi_meter' => $geo['akurasi_meter'], 'geo_masuk_jarak_meter' => $geo['jarak_meter'],
                    'geo_masuk_radius_meter' => $geo['radius_meter'], ...$snapshot,
                ]);
                return true;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($created === 'belum_buka') {
            Storage::disk('local')->delete($path);
            return back()->with('error', 'Absen Masuk belum dibuka. Periksa jadwal hari ini.');
        }
        if ($created === 'batas') {
            Storage::disk('local')->delete($path);
            return back()->with('error', 'Jadwal masuk telah diperbarui atau batas masuk telah berakhir. Periksa jadwal hari ini.');
        }
        if (!$created) {
            Storage::disk('local')->delete($path);
            return back()->with('error', 'Anda sudah memiliki absensi/izin hari ini.');
        }
        /* v6.4: one automatic WhatsApp notice about adjusted checkout time, Magang only. */
        try {
            $todayAttendance = \App\Models\Absensi::with('user.pengajuan')
                ->where('user_id', $user->id)->whereDate('tanggal', $now->toDateString())->first();
            if ($todayAttendance) app(\App\Services\WahaNotifications::class)->attendanceLate($todayAttendance);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Notifikasi jam pulang Magang gagal', ['user_id'=>$user->id]);
        }
        return back()->with('success', 'Absen Masuk berhasil.');
    }

    public function pulang(Request $request, JadwalAbsensiService $jadwal, \App\Services\NotifikasiPulangService $wa)
    {
        $this->canAttend($request);
        $request->validate([
            'foto_pulang' => ['required', 'file', 'image', 'mimes:jpeg,jpg', 'max:2048', 'dimensions:min_width=120,min_height=120,max_width=2048,max_height=2048'],
        ], [
            'foto_pulang.required' => 'Ambil foto sebelum absen pulang.',
            'foto_pulang.image' => 'Foto tidak valid. Ambil ulang foto.',
            'foto_pulang.mimes' => 'Format foto harus JPEG.',
            'foto_pulang.max' => 'Ukuran foto maksimal 2 MB.',
            'foto_pulang.dimensions' => 'Resolusi foto tidak sesuai. Ambil ulang foto.',
        ]);
        $geo = $request->attributes->get('simpkl_geolokasi');
        $now = now();
        \App\Services\AttendanceFaceCheck::validate($request->file('foto_pulang'), 'foto_pulang');
        $path = null;
        try {
        $hasil = DB::transaction(function () use ($request, $now, $jadwal, $geo, &$path) {
            $jadwal->lockSettings();
            $user = $request->user();
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            $user->refresh()->load('pengajuan');
            $this->canAttend($request);
            if ($now->toDateString() !== today()->toDateString()) return ['status'=>'tanggal_berubah'];
            $absen = Absensi::where('user_id', $user->id)
                ->whereDate('tanggal', $now->toDateString())->lockForUpdate()->first();
            if ($absen && (!$absen->jam_masuk || $absen->jam_pulang || in_array($absen->status, ['izin', 'sakit'], true))) return ['status' => 'invalid'];
            if (PengajuanIzin::where('user_id', $user->id)->whereDate('tanggal', $now->toDateString())
                ->where('status', 'menunggu')->exists()) return ['status' => 'invalid'];

            if (!$absen) {
                $aturan = $jadwal->aturan($user, $now);
                if (!$now->greaterThan($jadwal->batasMasuk($aturan, $now))) {
                    return ['status' => 'belum_batas'];
                }
                $snapshot = $jadwal->snapshotLupa($user, $now);
                $absen = new Absensi([
                    'user_id' => $user->id, 'tanggal' => $now->toDateString(), ...$snapshot,
                ]);
            } elseif (!$absen->pulang_wajib_pada) {
                /* Dukungan data absensi lama tanpa snapshot jadwal. */
                if (!$absen->jam_masuk) return ['status' => 'invalid'];
                $absen->fill($jadwal->snapshotMasuk($user, $absen->jam_masuk));
            }
            $target = $absen->pulang_wajib_pada;
            $opening = $jadwal->checkoutOpening($now, $absen->jadwal_pulang ?? $jadwal->aturan($user, $now)['pulang']);
            if (!$target || !$opening) return ['status' => 'jadwal_tidak_tersedia'];
            if (!CheckoutPolicy::isOpen($now, $opening)) {
                return ['status' => 'terlalu_awal', 'target' => $opening->format('H:i')];
            }
            $report = LaporanHarian::where('user_id',$user->id)->whereDate('tanggal',$now->toDateString())->lockForUpdate()->first();
            if (!$report?->final_pada) return ['status'=>'laporan_belum_final'];
            if (!$path) $path = $request->file('foto_pulang')->store('absensi-pulang', 'local');
            if (!$path) return ['status'=>'foto_gagal'];
            $absen->fill(['laporan_kegiatan'=>$report->laporan_kegiatan,'foto_kegiatan'=>$report->foto_kegiatan]);
            $kurang = $jadwal->menitKurang($now, $target);
            $absen->fill([
                'jam_pulang' => $now, 'menit_kurang' => $kurang, 'foto_pulang' => $path,
                'geo_pulang_latitude' => $geo['latitude'], 'geo_pulang_longitude' => $geo['longitude'],
                'geo_pulang_akurasi_meter' => $geo['akurasi_meter'], 'geo_pulang_jarak_meter' => $geo['jarak_meter'],
                'geo_pulang_radius_meter' => $geo['radius_meter'],
            ]);
            $absen->save();
            return ['status' => 'ok', 'id' => $absen->id, 'kurang' => $kurang];
        }, 3);
        } catch (\Throwable $e) {
            if ($path) {
                try {
                    if (!Absensi::where('foto_pulang', $path)->exists()) Storage::disk('local')->delete($path);
                } catch (\Throwable $cleanupError) {
                    \Illuminate\Support\Facades\Log::warning('Pemeriksaan berkas absen pulang tertunda.');
                }
            }
            throw $e;
        }
        if ($hasil['status'] !== 'ok' && $path) Storage::disk('local')->delete($path);
        if ($hasil['status'] === 'foto_gagal') return back()->with('error', 'Foto gagal disimpan. Silakan coba lagi.');

        if ($hasil['status'] === 'laporan_belum_final') return back()->with('error', 'Simpan laporan kegiatan secara permanen sebelum Absen Pulang.');
        if ($hasil['status'] === 'invalid') return back()->with('error', 'Absensi pulang sudah tercatat atau terdapat izin/sakit untuk hari ini.');
        if ($hasil['status'] === 'belum_batas') return back()->with('error', 'Absen Pulang tanpa Absen Masuk tersedia setelah batas jam masuk berakhir.');
        if ($hasil['status'] === 'terlalu_awal') return back()->with('error', 'Absen Pulang dibuka pukul '.$hasil['target'].' WIB.');
        if ($hasil['status'] === 'tanggal_berubah') return back()->with('error', 'Tanggal absensi telah berganti. Muat ulang halaman.');
        if ($hasil['status'] === 'jadwal_tidak_tersedia') return back()->with('error', 'Jadwal pulang tidak tersedia. Hubungi admin.');
        if ($hasil['kurang'] > 0) {
            try { $wa->kirimJikaAktif(Absensi::with('user.pengajuan')->findOrFail($hasil['id'])); }
            catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('Notifikasi pulang sebelum target gagal disiapkan', ['absensi_id' => $hasil['id']]); }
            return back()->with('success', 'Absen Pulang berhasil. Sisa waktu terhadap target: '.$hasil['kurang'].' menit.');
        }
        return back()->with('success', 'Absen Pulang berhasil dicatat.');
    }

    public function laporanHarian(Request $request, JadwalAbsensiService $jadwal)
    {
        $this->canAttend($request);
        $data = $request->validate([
            'aksi_laporan'=>['required','in:draf,final'],
            'laporan_kegiatan'=>['nullable','string','max:3000'],
            'foto_kegiatan'=>['nullable','image','mimes:jpeg,jpg,png,webp','max:2048'],
        ]);
        $text = trim((string) ($data['laporan_kegiatan'] ?? ''));
        if ($data['aksi_laporan'] === 'final' && mb_strlen($text) < 5) {
            throw \Illuminate\Validation\ValidationException::withMessages(['laporan_kegiatan'=>'Isi kegiatan minimal 5 karakter sebelum menyimpan final.']);
        }
        $path = $request->hasFile('foto_kegiatan') ? $request->file('foto_kegiatan')->store('laporan-kegiatan','local') : null;
        if ($request->hasFile('foto_kegiatan') && !$path) return back()->withInput()->with('error','Foto gagal disimpan.');
        $previous = null;
        try {
            $result = DB::transaction(function () use ($request,$jadwal,$data,$text,$path,&$previous) {
                $jadwal->lockSettings();
                $id = $request->user()->id;
                DB::table('users')->where('id',$id)->lockForUpdate()->first();
                $request->user()->refresh()->load('pengajuan');
                $this->canAttend($request);
                $date = today()->toDateString();
                $a = Absensi::where('user_id',$id)->whereDate('tanggal',$date)->lockForUpdate()->first();
                $report = LaporanHarian::where('user_id',$id)->whereDate('tanggal',$date)->lockForUpdate()->first();
                if ($report?->final_pada || $a?->jam_pulang) return 'locked';
                if (in_array($a?->status,['izin','sakit'],true) || PengajuanIzin::where('user_id',$id)->whereDate('tanggal',$date)->where('status','menunggu')->exists()) return 'exempt';
                if (!DailyReportWorkflow::isOpen(DailyReportWorkflow::opening(),now('Asia/Jakarta')->format('H:i'))) return 'early';
                $report ??= new LaporanHarian(['user_id'=>$id,'tanggal'=>$date]);
                $previous = $report->foto_kegiatan;
                $report->fill(['laporan_kegiatan'=>$text ?: null,'foto_kegiatan'=>$path ?: ($report->foto_kegiatan ?: $a?->foto_kegiatan),'final_pada'=>$data['aksi_laporan']==='final' ? now() : null]);
                $report->save();
                return 'ok';
            },3);
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($result !== 'ok') {
            if ($path) Storage::disk('local')->delete($path);
            return back()->with('error',match($result) {
                'locked'=>'Laporan telah dikunci dan tidak dapat diubah.',
                'early'=>'Laporan belum dibuka.',
                default=>'Laporan tidak tersedia untuk status izin/sakit hari ini.',
            });
        }
        if ($path && $previous && !Absensi::where('foto_kegiatan',$previous)->exists() && !LaporanHarian::where('foto_kegiatan',$previous)->exists()) Storage::disk('local')->delete($previous);
        return back()->with('success',$data['aksi_laporan']==='final' ? 'Laporan permanen tersimpan. Absen pulang mengikuti jadwal.' : 'Draf laporan tersimpan.');
    }

    public function fotoLaporan(Request $request, LaporanHarian $laporan)
    {
        abort_unless((int)$laporan->user_id === (int)$request->user()->id,404);
        return \App\Services\DailyReportPhoto::response($laporan);
    }

    public function izin(Request $request)
    {
        $this->canAttend($request);
        $data = $request->validate([
            'status' => ['required', Rule::in(['izin', 'sakit'])],
            'keterangan' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $created = DB::transaction(function () use ($request, $data) {
            $existing = Absensi::where('user_id', $request->user()->id)
                ->whereDate('tanggal', today())->lockForUpdate()->first();
            if ($existing) return false;
            Absensi::create(['user_id' => $request->user()->id, 'tanggal' => today(), ...$data]);
            return true;
        });
        return back()->with($created ? 'success' : 'error', $created
            ? 'Izin/sakit hari ini sudah tercatat.' : 'Hari ini sudah tercatat absensi/izin.');
    }

    public function riwayat(Request $request)
    {
        $participant = $request->user()->loadMissing('pengajuan');
        $placement = $participant->pengajuan;
        $entries = Absensi::query()->where('user_id', $participant->id);
        $archive = LaporanHarian::query()->where('user_id', $participant->id)
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('absensi')->whereColumn('absensi.user_id', 'laporan_harian.user_id')
                    ->whereColumn('absensi.tanggal', 'laporan_harian.tanggal')->whereNotNull('absensi.jam_pulang');
            });
        if ($placement?->status === 'diterima' && $placement->tanggal_mulai && $placement->tanggal_selesai
            && $placement->tanggal_mulai->lte($placement->tanggal_selesai)) {
            $archive->where(fn ($q) => $q->where('tanggal', '<', $placement->tanggal_mulai->toDateString())
                ->orWhere('tanggal', '>', $placement->tanggal_selesai->toDateString()));
        }

        $months = collect();
        foreach ([$entries, $archive] as $source) {
            $dates = (clone $source)->toBase()->selectRaw('SUBSTR(tanggal, 1, 7) as period_key')->distinct()->pluck('period_key');
            foreach ($dates as $date) {
                if (is_string($date) && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $date)) {
                    $months->put($date, \Illuminate\Support\Carbon::parse($date.'-01', 'Asia/Jakarta')->locale('id')->translatedFormat('F Y'));
                }
            }
        }
        $months = $months->sortKeysDesc();
        $period = $request->query('periode');
        $period = is_string($period) && $months->has($period) ? $period : '';
        if ($period !== '') {
            $from = $period.'-01';
            $until = \Illuminate\Support\Carbon::parse($from, 'Asia/Jakarta')->addMonth()->toDateString();
            foreach ([$entries, $archive] as $source) $source->where('tanggal', '>=', $from)->where('tanggal', '<', $until);
        }

        $pageOf = static function ($query, string $key) use ($request) {
            $input = $request->query($key);
            $page = is_scalar($input) && preg_match('/^[1-9][0-9]{0,5}$/D', (string) $input) ? (int) $input : 1;
            $ordered = $query->orderByDesc('tanggal')->orderByDesc('id');
            $result = (clone $ordered)->paginate(5, ['*'], $key, $page);
            if ($page > $result->lastPage()) $result = $ordered->paginate(5, ['*'], $key, $result->lastPage());
            return $result;
        };
        $list = $pageOf($entries, 'page');
        $reports = $pageOf($archive, 'laporan_page');
        $params = $period !== '' ? ['periode'=>$period] : [];
        $list->appends($params)->fragment('rh86-history');
        $reports->appends($params + ['page'=>$list->currentPage()])->fragment('rh86-archive');
        $reportDates = LaporanHarian::query()->where('user_id', $participant->id)
            ->whereIn(DB::raw('DATE(tanggal)'), $list->getCollection()->map(fn ($row) => $row->tanggal->toDateString()))
            ->get()->keyBy(fn ($row) => $row->tanggal->toDateString());
        return view('peserta.riwayat', compact('list','reports','reportDates','months','period','participant','placement'));
    }

    /** Foto kegiatan hanya boleh diakses oleh peserta pemilik absensi. */
    public function fotoRiwayat(Request $request, Absensi $absensi)
    {
        abort_unless($absensi->user_id === $request->user()->id, 404);
        $mime = \App\Services\PrivateDocument::requireFile($absensi->foto_kegiatan, 'laporan-kegiatan');
        return Storage::disk('local')->response($absensi->foto_kegiatan, 'foto-kegiatan.'.pathinfo($absensi->foto_kegiatan, PATHINFO_EXTENSION), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ], 'inline');
    }
}

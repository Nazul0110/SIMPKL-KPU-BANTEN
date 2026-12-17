<?php

namespace App\Http\Controllers;

use App\Models\PengaturanWaktuAbsensi;
use App\Models\User;
use App\Services\AttendanceScheduleRules;
use App\Services\JadwalAbsensiService;
use App\Services\SimpklWhatsAppDispatcher;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdminJadwalController extends Controller
{
    private const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];

    private function participants()
    {
        return User::query()->with('pengajuan')->where('role', 'peserta')->where('is_active', true)
            ->whereHas('pengajuan', fn ($q) => $q->where('status', 'diterima')->whereDate('tanggal_selesai', '>=', today()->addDay()));
    }

    private function key(string $tab, int $day, int $uid): string
    {
        return match ($tab) { 'hari' => 'hari-'.$day, 'individu' => 'peserta-'.$uid, default => 'global' };
    }

    private function revision(object $base, iterable $rows): string
    {
        $data = [];
        foreach ($rows as $row) $data[] = (array) $row;
        return hash('sha256', json_encode([$base->jam_masuk, $base->jam_pulang, $base->toleransi_menit, $data], JSON_THROW_ON_ERROR));
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'global');
        if (!in_array($tab, ['global', 'hari', 'individu', 'laporan'], true)) $tab = 'global';
        if ($tab === 'laporan') return view('admin.jam-kerja', ['tab'=>$tab, 'reportOpening'=>\App\Services\DailyReportWorkflow::opening()]);
        $hari = (int) $request->query('hari', 5);
        if (!isset(self::DAYS[$hari])) $hari = 5;
        $uid = (int) $request->query('peserta', 0);
        $base = PengaturanWaktuAbsensi::where('jenis', 'PKL')->firstOrFail();
        $today = CarbonImmutable::today(config('app.timezone', 'Asia/Jakarta'));
        $besok = $today->addDay()->toDateString();
        $days = self::DAYS;
        $participants = $tab === 'individu' ? $this->participants()->orderBy('name')->get() : collect();
        $selected = $participants->firstWhere('id', $uid);
        $key = $this->key($tab, $hari, $uid);
        $scopeRows = DB::table('jadwal_absensi_aturan')->where('kunci', $key)->orderBy('mulai')->get();
        $revision = $this->revision($base, $scopeRows);
        $periodStart = $selected?->pengajuan?->tanggal_mulai?->toDateString();
        $periodEnd = $selected?->pengajuan?->tanggal_selesai?->toDateString();
        $startDefault = $periodStart ? max($besok, $periodStart) : $besok;
        $nextDay = CarbonImmutable::parse($startDefault, $today->timezone);
        $dayPreview = $nextDay->addDays(($hari - $nextDay->dayOfWeekIso + 7) % 7);
        $preview = $tab === 'hari' ? $dayPreview : $nextDay;
        $current = $scopeRows->where('mulai', '<=', $preview->toDateString())->last();
        if ($current && $current->selesai && $current->selesai < $preview->toDateString()) $current = null;
        $upcoming = $scopeRows->where('mulai', '>=', $startDefault)->values();
        $rules = DB::table('jadwal_absensi_aturan')->whereIn('kunci', ['global', 'hari-'.$preview->dayOfWeekIso, 'peserta-'.$uid])->get();
        $global = AttendanceScheduleRules::resolve($base, $rules->where('kunci', 'global'), 0, $preview);
        $effective = $tab === 'global' ? $global : AttendanceScheduleRules::resolve($base, $rules, $tab === 'individu' ? $uid : 0, $preview);
        $defaults = $effective;
        $dayStates = [];
        if ($tab === 'hari') {
            $allDays = DB::table('jadwal_absensi_aturan')->whereIn('kunci', array_map(fn ($d) => 'hari-'.$d, array_keys($days)))->orderBy('mulai')->get();
            foreach ($days as $d => $label) {
                $date = $nextDay->addDays(($d - $nextDay->dayOfWeekIso + 7) % 7)->toDateString();
                $rule = $allDays->where('kunci', 'hari-'.$d)->where('mulai', '<=', $date)->last();
                $dayStates[$d] = ['special' => $rule && $rule->aktif && (!$rule->selesai || $rule->selesai >= $date)];
            }
        }
        $individualRules = null;
        $participantNames = $participants->keyBy('id');
        if ($tab === 'individu' && !$selected) {
            $query = DB::table('jadwal_absensi_aturan as a')->whereIn('a.user_id', $this->participants()->select('users.id')->toBase())
                ->where('a.aktif', true)->where(fn ($q) => $q->whereNull('a.selesai')->orWhere('a.selesai', '>=', $besok))
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('jadwal_absensi_aturan as b')->whereColumn('b.kunci', 'a.kunci')->whereColumn('b.mulai', '>', 'a.mulai')->where('b.mulai', '<=', $besok));
            $individualRules = $query->orderBy('a.user_id')->orderBy('a.mulai')->paginate(\App\Services\ResponsiveList::size($request, 10), ['a.*'], 'jadwal_page')
                ->appends(['tab'=>'individu'] + \App\Services\ResponsiveList::query($request));
        }
        return view('admin.jam-kerja', compact('tab', 'hari', 'uid', 'days', 'participants', 'selected', 'today', 'revision', 'current', 'upcoming', 'effective', 'defaults', 'startDefault', 'periodEnd', 'dayPreview', 'preview', 'dayStates', 'individualRules', 'participantNames'));
    }

    public function simpanLaporan(Request $request, JadwalAbsensiService $schedule)
    {
        $data = $request->validate(['jam_laporan'=>['required','date_format:H:i']]);
        DB::transaction(function () use ($request,$schedule,$data) {
            $schedule->lockSettings();
            $base = PengaturanWaktuAbsensi::where('jenis','PKL')->firstOrFail();
            if ($data['jam_laporan'] >= \App\Services\DailyReportWorkflow::earliestCheckout()) {
                throw ValidationException::withMessages(['jam_laporan'=>'Jam pembukaan harus sebelum jam pulang paling awal pada pengaturan jadwal.']);
            }
            if ($base->jam_laporan === $data['jam_laporan']) return;
            $previous = $base->jam_laporan;
            $base->forceFill(['jam_laporan'=>$data['jam_laporan']])->save();
            DB::table('riwayat_perubahan_jadwal')->insert(['admin_id'=>$request->user()->id,'aksi'=>'ubah_jam_laporan','target'=>'laporan','sebelum'=>json_encode(['jam_laporan'=>$previous]),'sesudah'=>json_encode($data),'created_at'=>now(),'updated_at'=>now()]);
        },3);
        return redirect()->route('admin.jam-kerja',['tab'=>'laporan'])->with('success','Jam pembukaan laporan berhasil disimpan.');
    }

    public function simpanUmum(Request $request, JadwalAbsensiService $schedule)
    {
        $data = $request->validate([
            'cakupan' => ['required', 'in:global,hari,individu'],
            'aksi' => ['required', 'in:simpan'],
            'hari' => ['required_if:cakupan,hari', 'nullable', 'integer', 'between:1,5'],
            'user_id' => ['required_if:cakupan,individu', 'nullable', 'integer', 'min:1'],
            'revision' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
        ]);
        $tab = $data['cakupan'];
        $hari = (int) ($data['hari'] ?? 5);
        $uid = (int) ($data['user_id'] ?? 0);
        $key = $this->key($tab, $hari, $uid);
        $today = CarbonImmutable::today(config('app.timezone', 'Asia/Jakarta'))->toDateString();
        $tomorrow = CarbonImmutable::parse($today)->addDay()->toDateString();
        $mode = $request->validate(['aktif' => [$tab === 'global' ? 'nullable' : 'required', 'in:0,1']]);
        $active = $tab === 'global' || (string) ($mode['aktif'] ?? '') === '1';
        $input = $active ? $request->validate([
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i'],
            'toleransi_menit' => ['required', 'integer', 'between:0,240'],
        ]) : [];
        if ($active && ($errors = JadwalAbsensiService::validasiJadwal($input['jam_masuk'], $input['jam_pulang'], (int) $input['toleransi_menit'], $input['jam_buka']))) {
            throw ValidationException::withMessages($errors);
        }
        $result = DB::transaction(function () use ($request, $schedule, $data, $tab, $hari, $uid, $key, $tomorrow, $active, $input) {
            $schedule->lockSettings();
            $base = PengaturanWaktuAbsensi::where('jenis', 'PKL')->firstOrFail();
            if ($active && $input['jam_pulang'] <= $base->jam_laporan) throw ValidationException::withMessages(['jam_pulang'=>'Jam pulang harus setelah jam pembukaan laporan kegiatan.']);
            $from = $tomorrow;
            $until = null;
            if ($tab === 'individu') {
                $user = User::whereKey($uid)->lockForUpdate()->first();
                $p = $user?->pengajuan;
                if (!$user || $user->role !== 'peserta' || !$user->is_active || !$p || $p->status !== 'diterima') {
                    throw ValidationException::withMessages(['user_id' => 'Peserta tidak tersedia untuk pengaturan jadwal.']);
                }
                $from = max($from, $p->tanggal_mulai->toDateString());
                $until = $p->tanggal_selesai->toDateString();
                if ($from > $until) throw ValidationException::withMessages(['user_id' => 'Periode kegiatan peserta telah berakhir.']);
            }
            $scope = DB::table('jadwal_absensi_aturan')->where('kunci', $key)->orderBy('mulai')->get();
            if (!hash_equals($this->revision($base, $scope), $data['revision'])) {
                throw ValidationException::withMessages(['revision' => 'Jadwal telah berubah. Periksa data terbaru sebelum menyimpan kembali.']);
            }
            $before = DB::table('jadwal_absensi_aturan')->get();
            $new = [
                'kunci' => $key, 'user_id' => $tab === 'individu' ? $uid : null, 'hari' => $tab === 'hari' ? $hari : null,
                'mulai' => $from, 'selesai' => $until,
                'jam_buka' => $active ? $input['jam_buka'] : null,
                'jam_masuk' => $active ? $input['jam_masuk'] : substr($base->jam_masuk, 0, 5),
                'jam_pulang' => $active ? $input['jam_pulang'] : substr($base->jam_pulang, 0, 5),
                'toleransi_menit' => $active ? (int) $input['toleransi_menit'] : (int) $base->toleransi_menit,
                'aktif' => $active,
            ];
            $pending = $scope->where('mulai', '>=', $from);
            $old = $scope->where('mulai', '<=', $from)->last();
            $same = $old && (!$old->selesai || $old->selesai >= $from) && (bool) $old->aktif === $active
                && (!$active || (($old->jam_buka ?? '00:00') === $new['jam_buka'] && $old->jam_masuk === $new['jam_masuk'] && $old->jam_pulang === $new['jam_pulang'] && (int) $old->toleransi_menit === $new['toleransi_menit']))
                && $old->selesai === $until && !$scope->contains(fn ($r) => $r->mulai > $from);
            if ($same || (!$active && !$old && $pending->isEmpty())) return null;
            if ($pending->isNotEmpty()) DB::table('jadwal_absensi_aturan')->where('kunci', $key)->where('mulai', '>=', $from)->delete();
            if ($tab === 'individu') {
                DB::table('jadwal_absensi_aturan')->where('kunci', $key)->where('mulai', '<', $from)
                    ->where(fn ($q) => $q->whereNull('selesai')->orWhere('selesai', '>=', $from))
                    ->update(['selesai' => CarbonImmutable::parse($from)->subDay()->toDateString(), 'updated_at' => now()]);
            }
            DB::table('jadwal_absensi_aturan')->insert($new + ['created_at' => now(), 'updated_at' => now()]);
            $auditId = DB::table('riwayat_perubahan_jadwal')->insertGetId([
                'admin_id' => $request->user()->id,
                'aksi' => !$active ? 'akhiri_jadwal_'.$tab : 'ubah_jadwal_'.$tab,
                'target' => $key,
                'sebelum' => json_encode($scope->values()->all(), JSON_THROW_ON_ERROR),
                'sesudah' => json_encode($new, JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return ['before' => $before, 'after' => DB::table('jadwal_absensi_aturan')->get(), 'base' => $base, 'auditId' => $auditId, 'from' => $from];
        }, 3);
        if ($result === null) return redirect()->route('admin.jam-kerja', ['tab' => $tab, 'hari' => $hari, 'peserta' => $uid ?: null])->with('success', 'Tidak ada perubahan jadwal.');
        try {
            $this->notifyChanges($result, $tab, $hari, $uid);
        } catch (\Throwable $e) {
            Log::warning('Notifikasi perubahan jadwal belum dapat disiapkan.', ['audit_id' => $result['auditId']]);
        }
        return redirect()->route('admin.jam-kerja', ['tab' => $tab, 'hari' => $hari, 'peserta' => $uid ?: null])
            ->with('success', 'Jadwal berhasil disimpan. Berlaku mulai hari kegiatan berikutnya sesuai cakupan jadwal.');
    }

    private function notifyChanges(array $result, string $tab, int $hari, int $uid): void
    {
        $zone = config('app.timezone', 'Asia/Jakarta');
        $start = CarbonImmutable::parse($result['from'], $zone);
        $this->participants()->when($tab === 'individu', fn ($q) => $q->whereKey($uid))
            ->whereHas('pengajuan', fn ($q) => $q->whereDate('tanggal_selesai', '>=', $result['from'])->whereNotNull('consent_at'))
            ->chunkById(100, function ($users) use ($result, $tab, $hari, $start, $zone) {
                foreach ($users as $user) {
                    $p = $user->pengajuan;
                    $first = max($start->toDateString(), $p->tanggal_mulai->toDateString());
                    $date = CarbonImmutable::parse($first, $zone);
                    $end = min($date->addDays(30)->toDateString(), $p->tanggal_selesai->toDateString());
                    $holidays = DB::table('hari_libur_simpkl')->whereBetween('tanggal', [$first, $end])->pluck('tanggal')->flip();
                    $special = DB::table(\App\Services\WorkCalendar::TABLE)->whereBetween('tanggal',[$first,$end])->pluck('tanggal')->flip();
                    for (; $date->toDateString() <= $end; $date = $date->addDay()) {
                        if ($special->has($date->toDateString()) || !\App\Services\WorkCalendar::working($date->isWeekend(),$holidays->has($date->toDateString()),false) || ($tab === 'hari' && $date->dayOfWeekIso !== $hari)) continue;
                        $before = AttendanceScheduleRules::resolve($result['base'], $result['before'], (int) $user->id, $date);
                        $after = AttendanceScheduleRules::resolve($result['base'], $result['after'], (int) $user->id, $date);
                        if (array_intersect_key($before, array_flip(['buka', 'masuk', 'pulang', 'toleransi'])) === array_intersect_key($after, array_flip(['buka', 'masuk', 'pulang', 'toleransi']))) continue;
                        $limit = CarbonImmutable::parse($date->toDateString().' '.$after['masuk'], $zone)->addMinutes($after['toleransi'])->format('H:i');
                        app(SimpklWhatsAppDispatcher::class)->enqueue($p, 'jadwal_diubah', 'jadwal-'.$result['auditId'], [
                            'jam_masuk' => $after['masuk'], 'jam_pulang' => $after['pulang'],
                            'tanggal_berlaku' => $date->format('d/m/Y').' (absen dibuka '.$after['buka'].' WIB; batas masuk '.$limit.' WIB; jadwal harian dapat dilihat di SIMPKL)',
                        ]);
                        break;
                    }
                }
            });
    }
}

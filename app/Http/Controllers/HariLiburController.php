<?php

namespace App\Http\Controllers;

use App\Services\WorkCalendar;
use App\Services\JadwalAbsensiService;
use App\Services\DailyReportWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HariLiburController extends Controller
{
    public function admin(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin',403);
        return view('hari-libur.kalender',$this->calendarData($request,true));
    }

    public function peserta(Request $request): View
    {
        return view('hari-libur.kalender',$this->calendarData($request,false));
    }

    private function calendarData(Request $request, bool $isAdmin): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $bulan = $request->query('bulan',$today->format('Y-m'));
        abort_unless(is_string($bulan) && preg_match('/^20[2-9][0-9]-(0[1-9]|1[0-2])$/D',$bulan),404);
        $awal = CarbonImmutable::parse($bulan.'-01','Asia/Jakarta');
        $akhir = $awal->endOfMonth();
        $range = [$awal->toDateString(),$akhir->toDateString()];
        $items = DB::table('hari_libur_simpkl')->whereBetween('tanggal',$range)->orderBy('tanggal')->get();
        $specials = DB::table(WorkCalendar::TABLE)->whereBetween('tanggal',$range)->orderBy('tanggal')->get();
        $byDate = $items->keyBy('tanggal');
        $specialByDate = $specials->keyBy('tanggal');
        $dipilih = $request->query('tanggal');
        if (!is_string($dipilih) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$dipilih) || substr($dipilih,0,7) !== $bulan || (int)substr($dipilih,8,2) < 1 || (int)substr($dipilih,8,2) > $akhir->day) {
            $dipilih = $bulan === $today->format('Y-m') ? $today->toDateString() : $awal->toDateString();
        }
        $tab = $request->query('tab','libur') === 'khusus' ? 'khusus' : 'libur';
        $minggu = []; $baris = []; $jumlahHariKerja = 0;
        for ($day = $awal->startOfWeek(CarbonImmutable::MONDAY); $day->lessThanOrEqualTo($akhir->endOfWeek(CarbonImmutable::SUNDAY)); $day = $day->addDay()) {
            $tanggal = $day->toDateString();
            $inside = $day->month === $awal->month;
            $holiday = $inside ? $byDate->get($tanggal) : null;
            $special = $inside ? $specialByDate->get($tanggal) : null;
            $working = WorkCalendar::working($day->isWeekend(),$holiday !== null,$special !== null);
            if ($inside && $working) $jumlahHariKerja++;
            $state = $special ? 'special' : ($holiday ? $holiday->sumber : ($working ? 'kerja' : 'weekend'));
            $baris[] = ['tanggal'=>$tanggal,'nomor'=>$day->day,'di_bulan'=>$inside,'state'=>$state,'libur'=>$holiday,'special'=>$special,'dipilih'=>$tanggal===$dipilih,'hari_ini'=>$tanggal===$today->toDateString()];
            if (count($baris) === 7) { $minggu[] = $baris; $baris = []; }
        }
        $edit = null;
        if ($isAdmin && is_scalar($request->query('edit')) && ctype_digit((string)$request->query('edit'))) {
            $edit = ($tab === 'khusus' ? $specials : $items->where('sumber','kantor'))->firstWhere('id',(int)$request->query('edit'));
            if ($edit && $edit->tanggal <= $today->toDateString()) $edit = null;
        }
        $base = \App\Models\PengaturanWaktuAbsensi::where('jenis','PKL')->firstOrFail();
        $date = CarbonImmutable::parse($dipilih,'Asia/Jakarta');
        $global = \App\Services\AttendanceScheduleRules::resolve($base,DB::table('jadwal_absensi_aturan')->where('kunci','global')->where('mulai','<=',$dipilih)->get(),0,$date);
        $pilihan = $byDate->get($dipilih); $specialPilihan = $specialByDate->get($dipilih);
        $activeHolidays = $items->filter(fn($item) => !$specialByDate->has($item->tanggal));
        $jumlahNasional = $activeHolidays->where('sumber','nasional')->count(); $jumlahKantor = $activeHolidays->where('sumber','kantor')->count();
        return compact('isAdmin','bulan','tab','minggu','items','specials','specialByDate','dipilih','pilihan','specialPilihan','edit','jumlahHariKerja','jumlahNasional','jumlahKantor','global') + [
            'bulanLabel'=>$awal->locale('id')->translatedFormat('F Y'),'bulanSebelumnya'=>$awal->subMonth()->format('Y-m'),'bulanBerikutnya'=>$awal->addMonth()->format('Y-m'),
            'calendarRoute'=>$isAdmin ? 'admin.hari-libur' : 'peserta.hari-libur','today'=>$today->toDateString(),'tomorrow'=>$today->addDay()->toDateString(),
        ];
    }

    private function validateInput(Request $request, bool $special): array
    {
        $data = $request->validate(['tanggal'=>['required','date_format:Y-m-d','after:today','before_or_equal:2099-12-31'],'nama'=>['required','string','max:120']] + ($special ? [
            'jam_buka'=>['required','date_format:H:i'],'jam_masuk'=>['required','date_format:H:i'],'jam_pulang'=>['required','date_format:H:i'],'toleransi_menit'=>['required','integer','between:0,240'],
        ] : []));
        $data['nama'] = trim($data['nama']);
        if ($data['nama'] === '') throw ValidationException::withMessages(['nama'=>'Nama kegiatan wajib diisi.']);
        if ($special) {
            $data['toleransi_menit'] = (int)$data['toleransi_menit'];
            $errors = JadwalAbsensiService::validasiJadwal($data['jam_masuk'],$data['jam_pulang'],$data['toleransi_menit'],$data['jam_buka']);
            if ($errors) throw ValidationException::withMessages($errors);
        }
        return $data;
    }

    private function ensureFuture(string $date): void
    {
        if ($date <= now('Asia/Jakarta')->toDateString()) throw ValidationException::withMessages(['tanggal'=>'Perubahan hanya untuk tanggal mendatang.']);
    }

    private function ensureNoRecords(string $date): void
    {
        $this->ensureFuture($date);
        if (DB::table('absensi')->where('tanggal',$date)->exists() || DB::table('laporan_harian')->where('tanggal',$date)->exists() || DB::table('pengajuan_izin')->where('tanggal',$date)->whereIn('status',['menunggu','disetujui'])->exists()) {
            throw ValidationException::withMessages(['tanggal'=>'Tanggal memiliki absensi, laporan, atau pengajuan izin aktif. Selesaikan terlebih dahulu.']);
        }
    }

    private function audit(Request $request, string $action, ?object $before, ?object $after): void
    {
        $date = $after?->tanggal ?? $before?->tanggal;
        DB::table('riwayat_perubahan_jadwal')->insert(['admin_id'=>$request->user()->id,'aksi'=>$action,'target'=>$date,'sebelum'=>json_encode($before,JSON_THROW_ON_ERROR),'sesudah'=>json_encode($after,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
    }

    private function change(Request $request, bool $special, string $action, ?int $id = null): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin',403);
        $data = $action === 'hapus' ? [] : $this->validateInput($request,$special);
        $table = $special ? WorkCalendar::TABLE : 'hari_libur_simpkl';
        $result = DB::transaction(function () use ($request,$special,$action,$id,$data,$table) {
            app(JadwalAbsensiService::class)->lockSettings();
            $query = DB::table($table)->when(!$special,fn($q) => $q->where('sumber','kantor'));
            $before = $id === null ? null : (clone $query)->where('id',$id)->lockForUpdate()->first();
            if ($id !== null) abort_unless($before,404);
            if ($before) $this->ensureFuture($before->tanggal);
            $date = $data['tanggal'] ?? $before->tanggal;
            $this->ensureFuture($date);
            if ($action !== 'hapus') {
                $same = $before && collect($data)->every(fn($v,$k) => (string)$before->{$k} === (string)$v);
                if ($same) return ['date'=>$date,'changed'=>false];
            }
            if ($before) $this->ensureNoRecords($before->tanggal);
            $this->ensureNoRecords($date);
            if (!$special) {
                foreach (array_unique(array_filter([$date,$before?->tanggal])) as $d) {
                    if (DB::table(WorkCalendar::TABLE)->where('tanggal',$d)->exists()) throw ValidationException::withMessages(['tanggal'=>'Batalkan hari kerja khusus pada tanggal ini terlebih dahulu.']);
                }
            }
            if ($action !== 'hapus') {
                if (DB::table($table)->where('tanggal',$date)->when($id !== null,fn($q) => $q->where('id','<>',$id))->exists()) throw ValidationException::withMessages(['tanggal'=>'Tanggal sudah terdaftar pada pengaturan ini.']);
                if ($special) {
                    $day = CarbonImmutable::parse($date,'Asia/Jakarta');
                    $holiday = DB::table('hari_libur_simpkl')->where('tanggal',$date)->exists();
                    if (WorkCalendar::working($day->isWeekend(),$holiday,false)) throw ValidationException::withMessages(['tanggal'=>'Hari kerja khusus hanya untuk hari libur atau akhir pekan.']);
                    if ($data['jam_pulang'] <= DailyReportWorkflow::opening()) throw ValidationException::withMessages(['jam_pulang'=>'Jam pulang harus setelah pembukaan laporan kegiatan.']);
                }
            }
            $after = null;
            if ($action === 'hapus') DB::table($table)->where('id',$id)->delete();
            else {
                $values = $data + ['updated_at'=>now()];
                if ($action === 'tambah') $id = DB::table($table)->insertGetId($values + ($special ? [] : ['sumber'=>'kantor']) + ['created_at'=>now()]);
                else DB::table($table)->where('id',$id)->update($values);
                $after = DB::table($table)->where('id',$id)->first();
            }
            $this->audit($request,'kalender_'.($special ? 'kerja' : 'libur').'_'.$action,$before,$after);
            return ['date'=>$date,'changed'=>true];
        },3);
        $message = !$result['changed'] ? 'Tidak ada perubahan.' : match ($action) {'tambah'=>'Jadwal berhasil ditambahkan.','ubah'=>'Jadwal berhasil diperbarui.',default=>'Jadwal berhasil dibatalkan.'};
        return redirect()->route('admin.hari-libur',['bulan'=>substr($result['date'],0,7),'tanggal'=>$result['date'],'tab'=>$special ? 'khusus' : 'libur'])->with('success',$message);
    }

    public function store(Request $request): RedirectResponse { return $this->change($request,false,'tambah'); }
    public function update(Request $request,int $id): RedirectResponse { return $this->change($request,false,'ubah',$id); }
    public function destroy(Request $request,int $id): RedirectResponse { return $this->change($request,false,'hapus',$id); }
    public function storeSpecial(Request $request): RedirectResponse { return $this->change($request,true,'tambah'); }
    public function updateSpecial(Request $request,int $id): RedirectResponse { return $this->change($request,true,'ubah',$id); }
    public function destroySpecial(Request $request,int $id): RedirectResponse { return $this->change($request,true,'hapus',$id); }
}

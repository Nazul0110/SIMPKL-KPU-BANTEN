<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Absensi;
use App\Services\LaporanXlsx;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\RekapKehadiranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminLaporanController extends Controller
{
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'jenis' => ['nullable', Rule::in(['semua', 'Magang', 'PKL'])],
            'cari' => ['nullable', 'string', 'max:100'],
            'periode' => ['nullable', Rule::in(['semua', 'aktif', 'selesai', 'belum_mulai'])],
            'format' => ['nullable', Rule::in(['csv', 'xlsx', 'print'])],
        ]);
        return ['jenis'=>$data['jenis'] ?? 'semua', 'cari'=>trim($data['cari'] ?? ''), 'periode'=>$data['periode'] ?? 'semua'];
    }

    private function users(array $filters)
    {
        $today = now('Asia/Jakarta')->toDateString();
        return User::with('pengajuan')->where('role', 'peserta')
            ->whereHas('pengajuan', function ($q) use ($filters, $today) {
                $q->where('status','diterima');
                if ($filters['jenis'] !== 'semua') $q->where('jenis',$filters['jenis']);
                if ($filters['cari'] !== '') $q->where(function ($q) use ($filters) {
                    $q->where('nis_nim','like','%'.$filters['cari'].'%')->orWhere('nama','like','%'.$filters['cari'].'%');
                });
                if ($filters['periode'] === 'aktif') $q->whereDate('tanggal_mulai','<=',$today)->whereDate('tanggal_selesai','>=',$today);
                if ($filters['periode'] === 'selesai') $q->whereDate('tanggal_selesai','<',$today);
                if ($filters['periode'] === 'belum_mulai') $q->whereDate('tanggal_mulai','>',$today);
            })->orderBy('name')->orderBy('id');
    }

    private function rows(array $filters, RekapKehadiranService $service)
    {
        $libur = $service->hariLibur();
        $now = \Carbon\CarbonImmutable::now('Asia/Jakarta');
        $users = $this->users($filters)->get();
        $rows = collect();
        foreach ($users->chunk(100) as $batch) {
            foreach ($service->ringkasanBanyak($batch, $libur, $now) as $entry) {
                $rows->push($entry);
            }
        }
        return $rows;
    }

    public function index(Request $request, RekapKehadiranService $service)
    {
        $filters = $this->filters($request);
        $all = $this->rows($filters,$service);
        $valid = $all->filter(fn($e) => $e['rekap']['tersedia']);
        $dinilai = $valid->sum(fn($e) => $e['rekap']['jumlah']['hari_dinilai']);
        $hadir = $valid->sum(fn($e) => $e['rekap']['jumlah']['hadir']);
        $summary = ['total'=>$all->count(), 'magang'=>$all->filter(fn($e)=>$e['user']->pengajuan?->jenis==='Magang')->count(),
            'pkl'=>$all->filter(fn($e)=>$e['user']->pengajuan?->jenis==='PKL')->count(), 'dinilai'=>$dinilai, 'hadir'=>$hadir,
            'persen'=>$dinilai ? round($hadir/$dinilai*100,1) : null];
        $perPage = \App\Services\ResponsiveList::size($request, 12);
        $page = min(max(1,(int) ceil($all->count() / $perPage)), max(1, LengthAwarePaginator::resolveCurrentPage()));
        $list = new LengthAwarePaginator($all->forPage($page,$perPage)->values(),$all->count(),$perPage,$page,['path'=>$request->url(),'query'=>$request->query() + \App\Services\ResponsiveList::query($request)]);
        $rows = $list->getCollection();
        return view('admin.laporan',array_merge(compact('list','rows','summary','filters'),$filters));
    }

    private function presentationRows(array $rekap, User $peserta): array
    {
        if (!$rekap['tersedia']) return $rekap;
        $snapshots = Absensi::where('user_id', $peserta->id)
            ->whereBetween('tanggal', [$rekap['mulai']->toDateString(), $rekap['selesai']->toDateString()])
            ->get(['tanggal','jadwal_pulang'])->keyBy(fn($a) => $a->tanggal->toDateString());
        $now = now('Asia/Jakarta');
        $today = $now->toDateString();
        $open = \App\Services\DailyReportWorkflow::isOpen(\App\Services\DailyReportWorkflow::opening(), $now->format('H:i'));
        foreach ($rekap['baris'] as &$row) {
            $date = $row['tanggal']->toDateString();
            $stored = $snapshots->get($date)?->jadwal_pulang;
            $row['jadwal_pulang'] = is_string($stored) && preg_match('/^\d{2}:\d{2}(?::\d{2})?$/D', $stored) ? substr($stored,0,5) : null;
            $status = \App\Services\ParticipantReportRecap::reportStatus($row,$today,$open);
            if ($date > $today && !in_array($status,['Final','Draf','Laporan lama'],true) && $row['hari_kerja']) $status = 'Belum dijalani';
            $row['report_status'] = $status === 'Final' ? 'Selesai' : $status;
        }
        unset($row);
        return $rekap;
    }

    public function detail(User $peserta, RekapKehadiranService $service)
    {
        abort_unless($peserta->role === 'peserta', 404);
        $peserta->load('pengajuan');
        $rekap = $this->presentationRows($service->hitung($peserta, $service->hariLibur()), $peserta);
        abort_unless($rekap['tersedia'], 404);
        $foto = Absensi::where('user_id',$peserta->id)->whereBetween('tanggal',[$rekap['mulai']->toDateString(),$rekap['selesai']->toDateString()])->get(['id','tanggal','foto_masuk','foto_pulang','foto_kegiatan'])->keyBy(fn($a)=>$a->tanggal->toDateString());
        return view('admin.laporan-detail', compact('peserta', 'rekap','foto'));
    }

    private function collectiveData($rows): array
    {
        $data = [['Peserta','NIM/NISN','Jenis','Instansi','Mulai','Selesai','Hari Kerja','Hari Dinilai','Hadir','Izin','Sakit','Alpa','Terlambat','Menunggu Izin','Absen Belum Lengkap','Lupa Absen Masuk','Pulang Sebelum Target','Persentase Hadir (%)','Mulai Pencatatan Digital']];
        foreach ($rows as $entry) {
            $r = $entry['rekap'];
            if (!$r['tersedia']) {
                $u = $entry['user'];
                $data[] = array_pad([$u->name,(string)$u->pengajuan?->nis_nim,$u->pengajuan?->jenis,$u->pengajuan?->instansi_pendidikan,'Periode tidak tersedia'], 19, '');
                continue;
            }
            $j = $r['jumlah'];
            $data[] = [$r['nama'],(string)$r['nis_nim'],$r['jenis'],$r['instansi'],$r['mulai']->format('Y-m-d'),$r['selesai']->format('Y-m-d'),$j['hari_kerja'],$j['hari_dinilai'],$j['hadir'],$j['izin'],$j['sakit'],$j['alpa'],$j['terlambat'],$j['menunggu'],$j['belum_lengkap'],$j['lupa_absen_masuk'],$j['pulang_awal'],$j['hari_dinilai'] > 0 ? $j['persen_hadir'] : '',$r['mulai_digital']->format('Y-m-d')];
        }
        return $data;
    }

    private function download(array $data, string $filename, string $format, array $context = [])
    {
        if ($format === 'xlsx') {
            return response(LaporanXlsx::build($data, $context),200,['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Content-Disposition'=>'attachment; filename="'.$filename.'.xlsx"','Cache-Control'=>'private, no-store, max-age=0']);
        }
        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output','w');
            fwrite($out,"\xEF\xBB\xBF");
            foreach ($data as $row) fputcsv($out,array_map(fn($v)=>is_string($v)?self::csv($v):$v,$row),';','"','',"\r\n");
            fclose($out);
        },$filename.'-data-mentah.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }

    public function export(Request $request, RekapKehadiranService $service)
    {
        $filters = $this->filters($request);
        $rows = $this->rows($filters,$service);
        $format = ($request->input('format') ?? 'xlsx');
        if ($format === 'print') return response()->view('admin.laporan-cetak-kolektif',compact('rows','filters'))->header('Cache-Control','private, no-store');
        return $this->download($this->collectiveData($rows),'Rekap Kehadiran SIMPKL - '.now('Asia/Jakarta')->format('d-m-Y'),$format,$filters);
    }

    public function exportPeserta(User $peserta, RekapKehadiranService $service, Request $request)
    {
        abort_unless($peserta->role === 'peserta', 404);
        $request->validate(['format'=>['nullable',Rule::in(['csv','xlsx','print'])], 'mode'=>['nullable',Rule::in(['rekap','detail'])]]);
        $peserta->load('pengajuan');
        $r = $this->presentationRows($service->hitung($peserta, $service->hariLibur()), $peserta);
        abort_unless($r['tersedia'],404);
        if ($request->input('format') === 'print') {
            $mode = $request->input('mode') ?? 'rekap';
            return response()->view('admin.laporan-cetak-individu', ['rekap'=>$r,'mode'=>$mode])->header('Cache-Control','private, no-store');
        }
        $data = [['Peserta',$r['nama']],['NIM/NISN',(string)$r['nis_nim']],['Jenis',$r['jenis']],['Instansi',$r['instansi']],['Periode',$r['mulai']->format('d/m/Y').' - '.$r['selesai']->format('d/m/Y')]];
        if ($r['mulai_digital']->gt($r['mulai'])) $data[] = ['Mulai pencatatan digital',$r['mulai_digital']->format('d/m/Y')];
        foreach (['hari_kerja'=>'Hari Kerja','hari_dinilai'=>'Hari Dinilai','hadir'=>'Hadir','izin'=>'Izin','sakit'=>'Sakit','alpa'=>'Alpa','terlambat'=>'Terlambat','menunggu'=>'Menunggu Izin','belum_lengkap'=>'Absen Belum Lengkap','lupa_absen_masuk'=>'Lupa Absen Masuk','pulang_awal'=>'Pulang Sebelum Target','persen_hadir'=>'Persentase Hadir (%)'] as $key=>$label) $data[] = [$label, $key === 'persen_hadir' && !$r['jumlah']['hari_dinilai'] ? '' : $r['jumlah'][$key]];
        $data[] = [];
        $data[] = ['Tanggal','Hari','Jam Masuk','Jam Pulang','Target Kompensasi','Terlambat (menit)','Kurang Waktu (menit)','Status','Keterangan','Kegiatan Harian','Jenis Jadwal','Status Laporan','Jadwal Pulang'];
        foreach ($r['baris'] as $row) $data[] = [$row['tanggal']->format('Y-m-d'),$row['tanggal']->locale('id')->translatedFormat('l'),$row['masuk'] ?? '',$row['pulang'] ?? '',$row['pulang_wajib'] ?? '',$row['terlambat'],$row['kurang_waktu'],$row['status'],$row['keterangan'],$row['laporan_kegiatan'],$row['sumber_jadwal'] ?? '',$row['report_status'],$row['jadwal_pulang'] ?? ''];
        $namaFile = trim(substr(preg_replace('/[^A-Za-z0-9 ._-]+/', ' ', (string) $r['nama']), 0, 80), " ._-");
        if ($namaFile === '') $namaFile = 'Peserta '.$peserta->id;
        return $this->download($data,'Laporan Kehadiran - '.$namaFile.' - '.now('Asia/Jakarta')->format('d-m-Y'),($request->input('format') ?? 'xlsx'));
    }

    public function libur()
    {
        return redirect()->route('admin.hari-libur');
    }

    public function simpanLibur(Request $request)
    {
        return app(HariLiburController::class)->store($request);
    }

    public function hapusLibur(Request $request, int $id)
    {
        return app(HariLiburController::class)->destroy($request,$id);
    }

    private static function csv(?string $s): string
    {
        $s = (string) $s;
        return preg_match('/^[\s]*[=+@\-\t\r]/u', $s) ? "'".$s : $s;
    }
}

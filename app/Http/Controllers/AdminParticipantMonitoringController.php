<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PengajuanIzin;
use App\Models\SertifikatPengajuan;
use App\Services\RekapKehadiranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class AdminParticipantMonitoringController extends Controller
{
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['aktif','selesai'])],
            'cari' => ['nullable','string','max:100'],
            'jenis' => ['nullable', Rule::in(['semua','Magang','PKL'])],
            'akun' => ['nullable', Rule::in(['semua','aktif','nonaktif'])],
        ]);
        return ['status' => $data['status'] ?? 'aktif', 'cari' => trim($data['cari'] ?? ''), 'jenis' => $data['jenis'] ?? 'semua', 'akun' => $data['akun'] ?? 'semua'];
    }

    private function query(array $f)
    {
        $op = $f['status'] === 'selesai' ? '<' : '>=';
        $today = today('Asia/Jakarta')->toDateString();
        return User::with('pengajuan')->where('role','peserta')
            ->whereHas('pengajuan', fn ($q) => $q->whereDate('tanggal_selesai',$op,$today)
                ->when($f['jenis'] !== 'semua', fn ($q) => $q->where('jenis',$f['jenis'])))
            ->when($f['akun'] !== 'semua', fn ($q) => $q->where('is_active',$f['akun'] === 'aktif'))
            ->when($f['cari'] !== '', function ($q) use ($f) {
                $term = '%'.$f['cari'].'%';
                $q->where(fn ($q) => $q->where('name','like',$term)->orWhereHas('pengajuan',fn ($p) => $p->where('nis_nim','like',$term)->orWhere('instansi_pendidikan','like',$term)->orWhere('nama','like',$term)));
            });
    }

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $statusPeserta = $filters['status'];
        $today = today('Asia/Jakarta')->toDateString();
        $jumlahAktif = User::where('role','peserta')->whereHas('pengajuan',fn ($q) => $q->whereDate('tanggal_selesai','>=',$today))->count();
        $jumlahSelesai = User::where('role','peserta')->whereHas('pengajuan',fn ($q) => $q->whereDate('tanggal_selesai','<',$today))->count();
        $base = $this->query($filters);
        $magangList = (clone $base)->whereHas('pengajuan',fn ($q) => $q->where('jenis','Magang'))->latest()->paginate(\App\Services\ResponsiveList::size($request, 12),['*'],'magang_page')->withQueryString()->appends(\App\Services\ResponsiveList::query($request));
        $pklList = (clone $base)->whereHas('pengajuan',fn ($q) => $q->where('jenis','PKL'))->latest()->paginate(\App\Services\ResponsiveList::size($request, 12),['*'],'pkl_page')->withQueryString()->appends(\App\Services\ResponsiveList::query($request));
        $resetLogs = DB::table('password_reset_logs as r')
            ->join('users as peserta','peserta.id','=','r.peserta_id')->join('users as admin','admin.id','=','r.admin_id')
            ->leftJoin('pengajuan_magang as p','p.id','=','peserta.pengajuan_id')
            ->select('peserta.name as peserta_name','p.nis_nim','admin.name as admin_name','r.created_at')->orderByDesc('r.id')->limit(8)->get();
        return view('admin.peserta',compact('magangList','pklList','resetLogs','statusPeserta','jumlahAktif','jumlahSelesai','filters'));
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);
        $request->validate(['format' => ['nullable', Rule::in(['csv','xlsx'])]]);
        if ($request->input('format') !== 'csv') {
            $data = (function () use ($query) {
                foreach ($query->lazyById(200) as $u) {
                    $p = $u->pengajuan;
                    yield [$u->name, (string) ($p?->nis_nim ?? ''), $p?->instansi_pendidikan, $p?->jenis,
                        $p?->tanggal_mulai?->format('Y-m-d'), $p?->tanggal_selesai?->format('Y-m-d'),
                        $u->is_active ? 'Aktif' : (($u->activated_at || $u->manual_deactivated_at) ? 'Nonaktif' : 'Belum Aktivasi')];
                }
            })();
            $scope = 'Periode: '.($filters['status'] === 'selesai' ? 'Selesai' : 'Aktif')
                .' | Kegiatan: '.ucfirst($filters['jenis']).' | Akun: '.ucfirst($filters['akun'])
                .($filters['cari'] !== '' ? ' | Pencarian: '.$filters['cari'] : '');
            return \App\Services\OperasionalXlsx::download(
                'Data Peserta SIMPKL - '.now('Asia/Jakarta')->format('d-m-Y'), 'Data Peserta', 'DATA PESERTA MAGANG DAN PKL',
                ['No.', 'Nama Peserta', 'NIM/NISN', 'Asal Instansi', 'Kegiatan', 'Tanggal Mulai', 'Tanggal Selesai', 'Status Akun'],
                $data, [6,30,23,34,13,16,16,15], $scope, [5,6], [], [7], [2]
            );
        }
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output','w');
            fwrite($out,"\xEF\xBB\xBF");
            fputcsv($out,['Nama','NIM/NISN','Instansi','Jenis','Mulai','Selesai','Status Akun'],';','"','');
            foreach ($query->lazyById(200) as $u) {
                $p = $u->pengajuan;
                fputcsv($out,array_map([self::class,'csv'],[$u->name,$p?->nis_nim,$p?->instansi_pendidikan,$p?->jenis,$p?->tanggal_mulai?->format('d/m/Y'),$p?->tanggal_selesai?->format('d/m/Y'),$u->is_active ? 'Aktif' : (($u->activated_at || $u->manual_deactivated_at) ? 'Nonaktif' : 'Belum Aktivasi')]),';','"','');
            }
            fclose($out);
        },'data-peserta-'.now('Asia/Jakarta')->format('Y-m-d').'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }

    private static function csv($value): string
    {
        $s = (string) $value;
        return preg_match('/^[\s]*[=+@\-]|^[\t\r\n]/u',$s) ? "'".$s : $s;
    }

    public function detail(Request $request, User $peserta, RekapKehadiranService $service)
    {
        abort_unless($peserta->role === 'peserta',404);
        $peserta->load('pengajuan');
        abort_unless($peserta->pengajuan,404);
        $p = $peserta->pengajuan;
        $tab = $request->query('tab','ringkasan');
        if (!in_array($tab,['ringkasan','identitas','absensi','laporan','izin','sertifikat'],true)) $tab = 'ringkasan';
        $today = today('Asia/Jakarta')->toDateString();
        $period = !$p->tanggal_mulai || !$p->tanggal_selesai ? 'Tidak tersedia' : ($p->tanggal_selesai->toDateString() < $today ? 'Selesai' : ($p->tanggal_mulai->toDateString() > $today ? 'Belum Mulai' : 'Berlangsung'));
        $listFilters = ['status'=>$period === 'Selesai' ? 'selesai' : 'aktif','cari'=>$p->nis_nim ?: $peserta->name];
        $rekap = null; $rows = null; $totalTelat = 0; $totalLaporan = 0;
        if (in_array($tab,['ringkasan','absensi','laporan'],true)) {
            $rekap = $service->hitung($peserta,$service->hariLibur());
            if ($rekap['tersedia']) {
                $past = collect($rekap['baris'])->filter(fn ($r) => $r['tanggal']->toDateString() <= $today);
                $totalTelat = $past->sum('terlambat');
                $logs = $past->filter(fn ($r) => $r['report_id'] || filled($r['laporan_kegiatan']) || filled($r['foto_kegiatan']));
                $totalLaporan = $logs->filter(fn ($r) => in_array($r['report_status'],['Final','Laporan lama'],true))->count();
                if ($tab !== 'ringkasan') {
                    $all = ($tab === 'laporan' ? $logs : $past)->sortByDesc(fn ($r) => $r['tanggal']->toDateString())->values();
                    $perPage = \App\Services\ResponsiveList::size($request, 15);
                    $page = min(max(1,(int) ceil($all->count() / $perPage)), max(1,(int) LengthAwarePaginator::resolveCurrentPage()));
                    $rows = new LengthAwarePaginator($all->forPage($page,$perPage)->values(),$all->count(),$perPage,$page,['path'=>$request->url(),'query'=>['tab'=>$tab] + \App\Services\ResponsiveList::query($request)]);
                }
            }
        }
        if ($tab === 'izin') $rows = PengajuanIzin::where('user_id',$peserta->id)->orderByDesc('tanggal')->paginate(\App\Services\ResponsiveList::size($request, 15))->withQueryString()->appends(\App\Services\ResponsiveList::query($request));
        if ($tab === 'sertifikat') $rows = SertifikatPengajuan::where('user_id',$peserta->id)->where('pengajuan_id',$p->id)->latest('requested_at')->paginate(\App\Services\ResponsiveList::size($request, 15))->withQueryString()->appends(\App\Services\ResponsiveList::query($request));
        $jadwalHariIni = $period === 'Berlangsung' && $peserta->is_active && $p->status === 'diterima' && in_array($p->jenis, ['Magang','PKL'], true)
            && \App\Services\WorkCalendar::isWorkday(today('Asia/Jakarta'))
            ? app(\App\Services\JadwalAbsensiService::class)->aturan($peserta,today('Asia/Jakarta')) : null;
        return view('admin.peserta-detail',compact('peserta','p','tab','period','listFilters','rekap','rows','totalTelat','totalLaporan','jadwalHariIni'));
    }
}

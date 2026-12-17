<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\PengajuanIzin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminIzinController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->validate(['status' => ['nullable', Rule::in(['semua', 'menunggu', 'disetujui', 'ditolak'])]])['status'] ?? 'menunggu';
        $list = PengajuanIzin::with(['user.pengajuan', 'reviewer'])
            ->when($filter !== 'semua', fn ($query) => $query->where('status', $filter))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal')->orderByDesc('id')->paginate(\App\Services\ResponsiveList::size($request, 15))->withQueryString()->appends(\App\Services\ResponsiveList::query($request));
        $menunggu = PengajuanIzin::where('status', 'menunggu')->count();
        return view('admin.izin', compact('list', 'filter', 'menunggu'));
    }

    public function decide(Request $request, PengajuanIzin $permohonan)
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan_admin' => ['nullable', 'string', 'max:500', 'required_if:keputusan,ditolak', 'min:5'],
        ]);

        $result = DB::transaction(function () use ($request, $permohonan, $data) {
            app(\App\Services\JadwalAbsensiService::class)->lockSettings();
            DB::table('users')->where('id', $permohonan->user_id)->lockForUpdate()->first();
            $item = PengajuanIzin::whereKey($permohonan->id)->lockForUpdate()->firstOrFail();
            if ($item->status !== 'menunggu') return 'selesai';
            if ($data['keputusan'] === 'disetujui') {
                if (!\App\Services\WorkCalendar::isWorkday($item->tanggal)) return 'libur';
                $existing = Absensi::where('user_id', $item->user_id)
                    ->whereDate('tanggal', $item->tanggal)->lockForUpdate()->first();
                if ($existing) return 'bentrok';
                Absensi::create([
                    'user_id' => $item->user_id,
                    'tanggal' => $item->tanggal->toDateString(),
                    'status' => $item->jenis,
                    'keterangan' => $item->keterangan,
                ]);
            }
            $item->update([
                'status' => $data['keputusan'],
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'diproses_oleh' => $request->user()->id,
                'diproses_pada' => now(),
            ]);
            return 'ok';
        });

        if ($result === 'ok') {
            $updated=$permohonan->fresh('user.pengajuan');
            $pengajuan=$updated?->user?->pengajuan;
            if ($pengajuan) app(\App\Services\SimpklWhatsAppDispatcher::class)->enqueue(
                $pengajuan, $data['keputusan']==='disetujui' ? 'izin_disetujui' : 'izin_ditolak',
                'izin-'.$updated->id.'-'.$data['keputusan'],
                ['jenis_izin'=>ucfirst((string)$updated->jenis),
                 'tanggal'=>$updated->tanggal?->format('d/m/Y'),
                 'catatan'=>(string)($updated->catatan_admin ?: 'Hubungi admin untuk informasi lebih lanjut.')]
            );
        }
        if ($result === 'libur') return back()->with('error', 'Tanggal izin merupakan hari libur.');
        if ($result === 'selesai') return back()->with('error', 'Pengajuan sudah diproses.');
        if ($result === 'bentrok') return back()->with('error', 'Peserta sudah memiliki catatan absensi pada tanggal tersebut.');
        return back()->with('success', $data['keputusan'] === 'disetujui' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
    }

    public function bukti(PengajuanIzin $permohonan)
    {
        $path = $permohonan->bukti_path;
        $mime = \App\Services\PrivateDocument::requireFile($path, 'pengajuan-izin');
        return Storage::disk('local')->download($path, 'lampiran-izin-'.$permohonan->id.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}

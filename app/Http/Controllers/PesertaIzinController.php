<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\PengajuanIzin;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PesertaIzinController extends Controller
{
    public function index(Request $request)
    {
        $pengajuan = $request->user()->load('pengajuan')->pengajuan;
        $list = PengajuanIzin::where('user_id', $request->user()->id)
            ->orderByDesc('tanggal')->orderByDesc('id')->paginate(15);
        $maxTanggal = now()->addDays(14)->toDateString();
        if ($pengajuan && $pengajuan->tanggal_selesai->toDateString() < $maxTanggal) {
            $maxTanggal = $pengajuan->tanggal_selesai->toDateString();
        }
        return view('peserta.izin', compact('pengajuan', 'list', 'maxTanggal'));
    }

    public function store(Request $request)
    {
        $user = $request->user()->load('pengajuan');
        $p = $user->pengajuan;
        abort_unless($p && $p->status === 'diterima' && $user->is_active, 403);

        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(14)->toDateString()],
            'jenis' => ['required', Rule::in(['izin', 'sakit'])],
            'keterangan' => ['required', 'string', 'min:10', 'max:500'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'],
        ]);
        $tanggal = Carbon::parse($data['tanggal'])->startOfDay();
        if (!$tanggal->betweenIncluded($p->mulaiPencatatan(), $p->tanggal_selesai)) {
            return back()->withInput()->with('error', 'Tanggal harus hari kerja dalam periode PKL/Magang.');
        }

        
        if (!\App\Services\WorkCalendar::isWorkday($tanggal)) {
            return back()->withInput()->with('error', 'Tanggal yang dipilih merupakan hari libur. Pengajuan izin tidak diperlukan.');
        }
        $path = null;
        if ($request->hasFile('bukti')) {
            $path = $request->file('bukti')->store('pengajuan-izin', 'local');
            if (!$path) return back()->with('error', 'Lampiran gagal disimpan.');
        }

        $oldPath = null;
        try {
            $result = DB::transaction(function () use ($user, $data, $path, &$oldPath) {
                /* Kunci pengguna sebagai titik sinkronisasi pengajuan dan keputusan admin. */
                app(\App\Services\JadwalAbsensiService::class)->lockSettings();
                if (!\App\Services\WorkCalendar::isWorkday(Carbon::parse($data['tanggal'], 'Asia/Jakarta'))) return 'libur';
                DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
                if (Absensi::where('user_id', $user->id)->whereDate('tanggal', $data['tanggal'])->exists()) {
                    return 'ada_absensi';
                }
                $existing = PengajuanIzin::where('user_id', $user->id)
                    ->whereDate('tanggal', $data['tanggal'])->lockForUpdate()->first();
                if ($existing && $existing->status !== 'ditolak') return 'sudah_ada';

                $values = [
                    'jenis' => $data['jenis'], 'keterangan' => $data['keterangan'],
                    'status' => 'menunggu', 'catatan_admin' => null,
                    'diproses_oleh' => null, 'diproses_pada' => null,
                ];
                if ($existing) {
                    if ($path) {
                        $oldPath = $existing->bukti_path;
                        $values['bukti_path'] = $path;
                    }
                    $existing->update($values);
                } else {
                    PengajuanIzin::create($values + [
                        'user_id' => $user->id,
                        'tanggal' => $data['tanggal'],
                        'bukti_path' => $path,
                    ]);
                }
                return 'ok';
            });
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($result !== 'ok') {
            if ($path) Storage::disk('local')->delete($path);
            return back()->with('error', match ($result) { 'libur'=>'Tanggal tersebut merupakan hari libur.', 'ada_absensi'=>'Tanggal tersebut sudah memiliki catatan absensi.', default=>'Pengajuan untuk tanggal tersebut sudah ada.' });
        }
        if ($oldPath && $oldPath !== $path) Storage::disk('local')->delete($oldPath);
        return redirect()->route('peserta.izin.index')->with('success', 'Pengajuan berhasil dikirim.');
    }
}

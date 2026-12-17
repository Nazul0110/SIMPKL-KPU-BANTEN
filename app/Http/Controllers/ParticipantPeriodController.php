<?php

namespace App\Http\Controllers;

use App\Models\PengajuanMagang;
use App\Models\User;
use App\Services\ParticipantLifecycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** SIMPKL v5.8: Koreksi periode pengajuan yang sudah diterima, tanpa hapus akun. */
final class ParticipantPeriodController extends Controller
{
    public function update(Request $request, User $peserta)
    {
        abort_unless($peserta->role === 'peserta', 404);

        $input = $request->validate([
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after:tanggal_mulai'],
            'alasan' => ['nullable', 'string', 'max:300'],
        ]);

        DB::transaction(function () use ($peserta, $input, $request): void {
            $user = User::query()->whereKey($peserta->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($user->role === 'peserta', 404);
            $pengajuan = PengajuanMagang::query()->whereKey($user->pengajuan_id)->lockForUpdate()->firstOrFail();
            abort_unless($pengajuan->status === 'diterima', 422);

            if ($pengajuan->mulai_digital && ($input['tanggal_mulai'] > $pengajuan->mulai_digital->toDateString() || $input['tanggal_selesai'] < $pengajuan->mulai_digital->toDateString())) {
                throw ValidationException::withMessages(['tanggal_mulai' => 'Periode baru harus tetap mencakup tanggal mulai pencatatan digital.']);
            }
            $diLuar = $user->absensi()
                ->where(function ($query) use ($input) {
                    $query->whereDate('tanggal', '<', $input['tanggal_mulai'])
                        ->orWhereDate('tanggal', '>', $input['tanggal_selesai']);
                })->exists();
            if ($diLuar) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Periode baru tidak boleh mengecualikan tanggal absensi yang sudah tercatat.',
                ]);
            }

            $lama = [
                'tanggal_mulai' => $pengajuan->tanggal_mulai?->format('Y-m-d'),
                'tanggal_selesai' => $pengajuan->tanggal_selesai?->format('Y-m-d'),
            ];
            $pengajuan->update([
                'tanggal_mulai' => $input['tanggal_mulai'],
                'tanggal_selesai' => $input['tanggal_selesai'],
            ]);
            Log::info('SIMPKL periode peserta diperbaiki oleh admin', [
                'admin_id' => $request->user()->id,
                'user_id' => $user->id,
                'pengajuan_id' => $pengajuan->id,
                'sebelum' => $lama,
                'sesudah' => [$input['tanggal_mulai'], $input['tanggal_selesai']],
                'alasan' => $input['alasan'] ?? null,
            ]);
        }, 3);

        $pengajuanBaru=$peserta->fresh('pengajuan')?->pengajuan;
        if ($pengajuanBaru) app(\App\Services\SimpklWhatsAppDispatcher::class)->enqueue(
            $pengajuanBaru,'periode_diubah','periode-'.$pengajuanBaru->id.'-'.uniqid('',true),
            ['tanggal_mulai'=>$pengajuanBaru->tanggal_mulai?->format('d/m/Y'),
             'tanggal_selesai'=>$pengajuanBaru->tanggal_selesai?->format('d/m/Y')]
        );
        $peserta->unsetRelation('pengajuan');
        $tab = ParticipantLifecycle::isFinished($peserta->fresh('pengajuan')) ? 'selesai' : 'aktif';
        return redirect()->route('admin.peserta', ['status' => $tab])
            ->with('success', 'Periode peserta berhasil diperbarui.');
    }
}

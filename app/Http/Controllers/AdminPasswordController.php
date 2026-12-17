<?php

namespace App\Http\Controllers;

use App\Models\PengajuanMagang;
use App\Models\User;
use App\Models\WhatsAppDeliveryLog;
use App\Models\WhatsAppNotificationRule;
use App\Models\WhatsAppSetting;
use App\Services\ParticipantTemporaryPasswordDelivery;
use App\Services\SimpklActivity;
use App\Support\ParticipantContacts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminPasswordController extends Controller
{
    public function reset(Request $request, User $peserta, ParticipantTemporaryPasswordDelivery $delivery)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        abort_unless($peserta->role === 'peserta', 404);
        if (!$peserta->is_active || !$peserta->pengajuan_id) {
            return back()->with('error', 'Akun belum aktif. Periksa status akun peserta.');
        }

        $mode = $request->input('delivery_mode');
        $confirmedNumber = ParticipantContacts::normalize(is_string($request->input('recipient')) ? $request->input('recipient') : null);
        if (!in_array($mode, ['whatsapp','manual'], true)) {
            return back()->with('error', 'Pilih metode penyampaian kata sandi sementara.');
        }
        $send = $mode === 'whatsapp';
        if ($send && (!$confirmedNumber || !$request->boolean('verified_recipient'))) {
            return back()->with('error', 'Pastikan nomor WhatsApp utama benar-benar milik peserta sebelum mengirim kata sandi.');
        }

        try {
            $result = DB::transaction(function () use ($peserta, $request, $send, $confirmedNumber) {
                $p = PengajuanMagang::whereKey($peserta->pengajuan_id)->lockForUpdate()->firstOrFail();
                $locked = User::whereKey($peserta->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->role === 'peserta' && $locked->is_active && (int)$locked->pengajuan_id === (int)$p->id, 403);
                if ($send) {
                    if (!$p->consent_at || ParticipantContacts::normalize($p->whatsapp) !== $confirmedNumber) {
                        throw ValidationException::withMessages(['recipient' => 'Nomor utama berubah atau persetujuan WhatsApp belum tersedia. Muat ulang dan periksa kontak peserta.']);
                    }
                    $settings = WhatsAppSetting::active();
                    if (!$settings->enabled || !$settings->sender_number || !WhatsAppNotificationRule::isAllowed('reset_password')) {
                        throw ValidationException::withMessages(['recipient' => 'Pengiriman otomatis reset kata sandi belum aktif. Aktifkan di Pengaturan WhatsApp, atau pilih serahkan langsung. Kata sandi belum diubah.']);
                    }
                }
                do {
                    $password = ParticipantTemporaryPasswordDelivery::generatePassword();
                } while (Hash::check($password, $locked->password));
                $locked->fill([
                    'password' => Hash::make($password),
                    'must_change_password' => true,
                    'password_reset_at' => now(),
                    'remember_token' => Str::random(60),
                ]);
                if ($send) $locked->saveQuietly();
                else $locked->save();
                $resetLogId = DB::table('password_reset_logs')->insertGetId([
                    'admin_id' => $request->user()->id,
                    'peserta_id' => $locked->id,
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
                $logId = null;
                if ($send) {
                    $log = WhatsAppDeliveryLog::create([
                        'pengajuan_id' => $p->id,
                        'jenis' => 'reset_password',
                        'nomor' => $confirmedNumber,
                        'session' => $settings->session,
                        'sender_number' => $settings->sender_number,
                        'dedup_key' => 'reset-sandi-v7251-'.$resetLogId,
                        'status' => 'diproses',
                        'message_body' => null,
                    ]);
                    $logId = $log->id;
                }
                return ['reset_id' => $resetLogId, 'delivery_id' => $logId, 'hash' => $locked->password, 'password' => $password];
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        SimpklActivity::record('keamanan', 'Kata sandi peserta direset', $request->user(), 'Peserta #'.$peserta->id, 'Berhasil', (int)$result['reset_id']);
        if (!$send) {
            return $this->recoveryResult($peserta, $result, 'manual');
        }
        $outcome = $delivery->send((int)$peserta->id, (int)$peserta->pengajuan_id, (int)$result['delivery_id'], $result['hash'], $result['password']);
        if ($outcome === 'accepted') {
            return redirect()->route('admin.peserta')->with('success', 'Kata sandi berhasil direset. Pesan kata sandi sementara telah diterima layanan WhatsApp untuk dikirim ke nomor utama peserta.');
        }
        if (in_array($outcome, ['failed', 'unknown'], true)) {
            return $this->recoveryResult($peserta, $result, $outcome);
        }
        return redirect()->route('admin.peserta')->with('error', 'Kata sandi sudah direset, tetapi pengiriman dilewati karena data atau pengaturan berubah. Periksa akun dan kontak peserta sebelum melakukan reset kembali.');
    }

    private function recoveryResult(User $peserta, array $result, string $outcome)
    {
        $current = User::whereKey($peserta->id)->first();
        if (!$current || $current->role !== 'peserta' || !$current->is_active || !$current->must_change_password || (int)$current->pengajuan_id !== (int)$peserta->pengajuan_id || !hash_equals($result['hash'], (string)$current->password)) {
            return redirect()->route('admin.peserta')->with('error', 'Kata sandi atau status akun telah berubah. Periksa kembali akun peserta.');
        }
        return response()->view('admin.password-reset-result', [
            'participantName' => $current->name,
            'temporaryPassword' => $result['password'],
            'outcome' => $outcome,
        ])->header('Cache-Control', 'private, no-store, max-age=0')->header('Referrer-Policy', 'no-referrer');
    }
}

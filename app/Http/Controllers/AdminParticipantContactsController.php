<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PengajuanMagang;
use App\Models\WhatsAppDeliveryLog;
use App\Support\ParticipantContacts;
use App\Services\SimpklActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminParticipantContactsController extends Controller
{
    public function update(Request $request, User $peserta)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        abort_unless($peserta->role === 'peserta' && $peserta->pengajuan_id, 404);
        $data = $request->validate([
            'whatsapp'=>['required','string','max:25'],
            'whatsapp_alternatif'=>['nullable','string','max:25'],
            'contact_version'=>['required','string','size:64'],
            'contact_action'=>['required','in:save,promote'],
            'verified'=>['accepted'],
        ], ['verified.accepted'=>'Pastikan kedua nomor yang disimpan benar-benar milik peserta.']);

        $changed = DB::transaction(function () use ($peserta,$data) {
            $p = PengajuanMagang::whereKey($peserta->pengajuan_id)->lockForUpdate()->firstOrFail();
            $u = User::whereKey($peserta->id)->lockForUpdate()->firstOrFail();
            abort_unless($u->role === 'peserta' && (int) $u->pengajuan_id === (int) $p->id,404);
            if (!hash_equals(ParticipantContacts::version($p->whatsapp,$p->whatsapp_alternatif),$data['contact_version'])) {
                throw ValidationException::withMessages(['whatsapp'=>'Kontak telah berubah. Muat ulang halaman sebelum menyimpan.']);
            }
            $pair = ParticipantContacts::validatePair($data['whatsapp'],$data['whatsapp_alternatif'] ?? null);
            if ($data['contact_action'] === 'promote') {
                if (!$pair['whatsapp_alternatif']) throw ValidationException::withMessages(['whatsapp_alternatif'=>'Isi nomor alternatif sebelum menjadikannya nomor utama.']);
                $pair = ['whatsapp'=>$pair['whatsapp_alternatif'],'whatsapp_alternatif'=>$pair['whatsapp']];
            }
            $before = [$p->whatsapp,$p->whatsapp_alternatif];
            if ($before === array_values($pair)) return null;
            $primaryChanged = ParticipantContacts::normalize($before[0]) !== $pair['whatsapp'];
            $p->update($pair);
            $u->forceFill(['profile_phone'=>$pair['whatsapp']]);
            if ($primaryChanged && !$u->is_active && !$u->activated_at && $u->activation_hash) {
                $token = \Illuminate\Support\Str::random(64);
                $u->forceFill(['activation_hash'=>hash('sha256',$token),'activation_token'=>$token,'activation_expires_at'=>now()->addDays(14)]);
            }
            $u->save();
            if ($primaryChanged) {
                WhatsAppDeliveryLog::where('pengajuan_id',$p->id)->where('status','menunggu')
                    ->where('nomor','!=',$pair['whatsapp'])->update(['status'=>'dilewati','pesan_error'=>'Nomor utama peserta telah berubah.']);
            }
            return ['before'=>$before,'after'=>array_values($pair),'activation_renewed'=>$primaryChanged && !$u->is_active && !$u->activated_at && (bool) $u->activation_hash];
        });
        if ($changed) {
            $subject = 'Peserta #'.$peserta->id.' | Utama '.ParticipantContacts::masked($changed['before'][0]).' → '.ParticipantContacts::masked($changed['after'][0]).' | Alternatif '.ParticipantContacts::masked($changed['before'][1]).' → '.ParticipantContacts::masked($changed['after'][1]);
            SimpklActivity::record('administrasi','Kontak WhatsApp peserta diperbarui',$request->user(),$subject);
        }
        return redirect()->route('admin.peserta.detail',['peserta'=>$peserta,'tab'=>'identitas'])->with('success',$changed ? ('Kontak WhatsApp berhasil diperbarui. Notifikasi berikutnya menggunakan nomor utama.'.($changed['activation_renewed'] ? ' Kirim ulang aktivasi dari Detail Pengajuan; tautan lama tidak berlaku.' : '')) : 'Kontak WhatsApp tidak berubah.');
    }
}

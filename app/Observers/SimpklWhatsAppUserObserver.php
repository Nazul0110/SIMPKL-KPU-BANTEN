<?php
namespace App\Observers;

use App\Models\User;
use App\Services\SimpklWhatsAppDispatcher;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;

/** Security notices for participant accounts only; never WhatsApp a password. */
final class SimpklWhatsAppUserObserver implements ShouldHandleEventsAfterCommit
{
    public function updated(User $user): void
    {
        if ($user->role!=='peserta') return;
        try {
            $p=$user->pengajuan;
            if (!$p) return;
            $wa=app(SimpklWhatsAppDispatcher::class);
            if ($user->wasChanged('password') && !$user->wasChanged('is_active')) {
                $type=$user->must_change_password ? 'reset_password' : 'password_diubah';
                $stamp=now()->format('YmdHisv');
                $wa->enqueue($p,$type,'password-'.$user->id.'-'.$stamp);
            }
            if ($user->wasChanged('manual_deactivated_at') && $user->wasChanged('is_active')) {
                $type=$user->is_active ? 'akun_aktif' : 'akun_nonaktif';
                $wa->enqueue($p,$type,'akun-'.$user->id.'-'.now()->format('YmdHisv'));
            }
        } catch (\Throwable $e) {
            Log::warning('SIMPKL WA: notifikasi perubahan akun gagal diantrikan',['user_id'=>$user->id]);
        }
    }
}

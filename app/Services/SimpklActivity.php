<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class SimpklActivity
{
    public static function record(string $category, string $action, ?User $user = null, string $subject = '—', string $status = 'Berhasil', ?int $resetLog = null, string $fallback = 'Sistem'): void
    {
        try {
            $actor = $user ? ($user->role === 'admin' ? 'Admin · '.(string) $user->name : 'Peserta #'.$user->id) : $fallback;
            DB::table('simpkl_activity_events')->insert([
                'category' => $category,
                'action' => $action,
                'actor' => mb_substr($actor, 0, 180),
                'subject' => mb_substr($subject, 0, 180),
                'status' => $status,
                'reset_log_ref' => $resetLog,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Pencatatan aktivitas SIMPKL gagal.', ['kategori' => $category, 'jenis' => get_class($e)]);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AdminPasswordChangedNotification;
use App\Notifications\AdminResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Services\AdminAccountCredentials;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

class AdminForgotPasswordController extends Controller
{
    public function requestForm()
    {
        return view('auth.forgot-admin-password');
    }

    public function sendLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:180']]);
        $email = mb_strtolower(trim($data['email']));
        $generic = 'Jika email tersebut terdaftar sebagai admin aktif, tautan pemulihan akan dikirim. Periksa Inbox dan Spam.';

        $admin = User::query()->where('role', 'admin')->where('is_active', true)->where('email', $email)->first();
        if (!$admin) {
            return back()->with('success', $generic);
        }

        /* Jangan pernah menulis tautan/token reset ke log saat MAIL_MAILER=log. */
        if (config('mail.default') !== 'smtp' || !config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password')) {
            return back()->with('error', 'Email pemulihan belum aktif di server. Minta pengelola mengatur SMTP Gmail terlebih dahulu.');
        }

        try {
            $status = Password::broker('users')->sendResetLink(
                ['email' => $email, 'role' => 'admin', 'is_active' => true],
                function (User $user, string $token): void {
                    abort_unless($user->role === 'admin' && $user->is_active, 403);
                    $user->notify(new AdminResetPasswordNotification($token));
                }
            );
            if ($status === Password::RESET_THROTTLED) {
                return back()->with('error', 'Permintaan terlalu cepat. Tunggu sebentar sebelum meminta tautan lagi.');
            }
        } catch (Throwable $e) {
            Log::error('SIMPKL: gagal mengirim email reset admin', ['exception_type' => get_class($e)]);
            return back()->with('error', 'Pengiriman email gagal. Periksa pengaturan SMTP atau hubungi pengelola.');
        }

        return back()->with('success', $generic);
    }

    public function resetForm(Request $request, string $token)
    {
        $email = mb_strtolower(trim((string) $request->query('email', '')));
        /* URL tidak digunakan untuk mengidentifikasi akun sebelum token diverifikasi di POST. */
        return view('auth.reset-admin-password', compact('token', 'email'));
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', 'confirmed', 'max:72', PasswordRule::min(12)->letters()->numbers()],
        ]);
        $data['email'] = mb_strtolower(trim($data['email']));

        if (strlen($data['password']) > 72) return back()->withErrors(['password' => 'Kata sandi maksimal 72 byte.']);
        $admin = DB::transaction(function () use ($data) {
            $user = User::where('email', $data['email'])->where('role', 'admin')->where('is_active', true)->lockForUpdate()->first();
            if (!$user || !Password::broker('users')->tokenExists($user, $data['token'])) return null;
            AdminAccountCredentials::apply($user, null, $data['password']);
            return $user;
        });
        if (!$admin) return back()->withErrors(['email' => 'Tautan reset tidak valid, sudah digunakan, atau kedaluwarsa. Minta tautan baru.']);
        event(new PasswordReset($admin));
        try {
            if (config('mail.default') === 'smtp') $admin->notify(new AdminPasswordChangedNotification());
        } catch (Throwable $e) {
            Log::warning('SIMPKL: notifikasi perubahan password admin gagal', ['exception_type' => get_class($e)]);
        }

        \App\Services\SimpklActivity::record('keamanan', 'Kata sandi administrator dipulihkan', $admin, 'Akun');
        return redirect()->route('admin.login')->with('success', 'Password admin berhasil diperbarui. Silakan login menggunakan email admin.');
    }
}

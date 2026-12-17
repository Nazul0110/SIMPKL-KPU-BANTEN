<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AdminAccountCredentials;
use App\Services\AdminSecurityChallenge;
use App\Services\SimpklActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdminAccountSecurityController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $state = $request->session()->get(AdminSecurityChallenge::SESSION_KEY);
        if (!AdminSecurityChallenge::usable($state, $user, time())) {
            $request->session()->forget(AdminSecurityChallenge::SESSION_KEY);
            $state = null;
        }
        return view('auth.admin-security', compact('user', 'state'));
    }

    public function begin(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'operation' => ['required', 'in:email,password'],
            'current_password' => ['required', 'current_password', 'max:255'],
            'new_email' => ['required_if:operation,email', 'nullable', 'email', 'max:180'],
        ]);
        $email = $data['operation'] === 'email' ? mb_strtolower(trim($data['new_email'])) : null;
        if ($email !== null && ($email === mb_strtolower((string) $user->email) || User::where('email', $email)->exists())) {
            return back()->withErrors(['new_email' => 'Gunakan email baru yang belum terdaftar.']);
        }
        if (!filter_var($user->email, FILTER_VALIDATE_EMAIL) || config('mail.default') !== 'smtp' || !config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password')) {
            return back()->with('error', 'Verifikasi email tidak tersedia. Hubungi pengelola server. Tidak ada perubahan akun.');
        }
        if (config('session.driver') === 'cookie') return back()->with('error', 'Verifikasi akun memerlukan penyimpanan sesi di server.');
        $key = 'simpkl-admin-security-send:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) return back()->with('error', 'Batas permintaan kode tercapai. Coba kembali dalam beberapa menit.');
        RateLimiter::hit($key, 600);
        $request->session()->forget(AdminSecurityChallenge::SESSION_KEY);
        $old = AdminSecurityChallenge::code();
        $new = $email !== null ? AdminSecurityChallenge::code() : null;
        if ($new !== null) while ($new === $old) $new = AdminSecurityChallenge::code();
        $state = AdminSecurityChallenge::create($user, $data['operation'], $email, $old, $new, (string) config('app.key'), time());
        try {
            $this->sendCode($user->email, $old, $email === null ? 'Perubahan kata sandi' : 'Persetujuan perubahan email lama', $email);
            if ($email !== null) $this->sendCode($email, $new, 'Verifikasi email baru');
        } catch (\Throwable $e) {
            Log::warning('SIMPKL: pengiriman kode keamanan gagal.', ['jenis' => get_class($e)]);
            return back()->with('error', 'Kode tidak berhasil dikirim. Periksa layanan email. Akun tidak berubah.');
        }
        $request->session()->put(AdminSecurityChallenge::SESSION_KEY, $state);
        SimpklActivity::record('keamanan', 'Verifikasi perubahan akun diminta', $user, 'Akun', 'Menunggu verifikasi');
        return redirect()->route('admin.account.security')->with('success', 'Kode verifikasi telah dikirim. Periksa kotak masuk email.');
    }

    private function sendCode(string $email, #[\SensitiveParameter] string $code, string $purpose, ?string $proposed = null): void
    {
        $detail = $proposed === null ? "" : "Email yang diajukan: {$proposed}\n";
        Mail::raw("SIMPKL KPU Provinsi Banten

{$purpose}
{$detail}Kode verifikasi: {$code}

Kode berlaku 10 menit. Jangan bagikan kepada siapa pun. Jika Anda tidak meminta perubahan ini, abaikan email dan hubungi pengelola sistem.", function ($message) use ($email, $purpose) {
            $message->to($email)->subject('Verifikasi keamanan SIMPKL - '.$purpose);
        });
    }

    public function confirm(Request $request)
    {
        $user = $request->user();
        $state = $request->session()->get(AdminSecurityChallenge::SESSION_KEY);
        if (!AdminSecurityChallenge::usable($state, $user, time())) {
            $request->session()->forget(AdminSecurityChallenge::SESSION_KEY);
            return redirect()->route('admin.account.security')->with('error', 'Kode kedaluwarsa atau tidak berlaku. Ajukan kembali.');
        }
        $key = 'simpkl-admin-security-verify:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) return back()->with('error', 'Batas percobaan verifikasi tercapai. Coba kembali dalam beberapa menit.');
        RateLimiter::hit($key, 600);
        $state['attempts']++;
        $request->session()->put(AdminSecurityChallenge::SESSION_KEY, $state);
        if (!AdminSecurityChallenge::matches($state, $request->input('old_code'), $request->input('new_code'), (string) config('app.key'))) {
            if ($state['attempts'] >= AdminSecurityChallenge::MAX_ATTEMPTS) $request->session()->forget(AdminSecurityChallenge::SESSION_KEY);
            SimpklActivity::record('keamanan', 'Verifikasi perubahan akun ditolak', $user, 'Akun', 'Ditolak');
            return back()->with('error', 'Kode verifikasi tidak sesuai.');
        }
        $rules = ['current_password' => ['required', 'current_password', 'max:255']];
        if ($state['operation'] === 'password') $rules['password'] = ['required', 'confirmed', 'max:72', Password::min(12)->letters()->numbers()];
        $data = $request->validate($rules);
        if (isset($data['password']) && (strlen($data['password']) > 72 || Hash::check($data['password'], $user->password))) {
            return back()->withErrors(['password' => 'Gunakan kata sandi baru yang berbeda, 12–72 byte, berisi huruf dan angka.']);
        }
        $oldEmail = $user->email;
        $request->session()->forget(AdminSecurityChallenge::SESSION_KEY);
        $admin = DB::transaction(function () use ($user, $state, $data) {
            $admin = User::whereKey($user->id)->where('role', 'admin')->where('is_active', true)->lockForUpdate()->firstOrFail();
            if (!hash_equals($state['fingerprint'], AdminSecurityChallenge::fingerprint($admin)) || time() >= $state['expires'] || !Hash::check($data['current_password'], $admin->password)) {
                throw ValidationException::withMessages(['current_password' => 'Akun atau kode telah berubah. Ajukan verifikasi kembali.']);
            }
            AdminAccountCredentials::apply($admin, $state['operation'] === 'email' ? $state['email'] : null, $data['password'] ?? null);
            return $admin;
        });
        SimpklActivity::record('keamanan', $state['operation'] === 'email' ? 'Email administrator diperbarui' : 'Kata sandi administrator diperbarui', $admin, 'Akun');
        Auth::guard()->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        try {
            foreach (array_unique([$oldEmail, $admin->email]) as $address) {
                Mail::raw('Informasi keamanan akun SIMPKL: perubahan akun telah berhasil. Jika Anda tidak melakukan perubahan ini, segera hubungi pengelola server KPU.', fn ($m) => $m->to($address)->subject('Perubahan akun SIMPKL'));
            }
        } catch (\Throwable $e) {
            Log::warning('SIMPKL: pemberitahuan perubahan akun gagal.', ['jenis' => get_class($e)]);
        }
        return redirect()->route('admin.login')->with('success', 'Perubahan akun berhasil. Silakan masuk kembali.');
    }

    public function cancel(Request $request)
    {
        $request->session()->forget(AdminSecurityChallenge::SESSION_KEY);
        return redirect()->route('admin.account.security')->with('success', 'Permintaan perubahan dibatalkan.');
    }
}

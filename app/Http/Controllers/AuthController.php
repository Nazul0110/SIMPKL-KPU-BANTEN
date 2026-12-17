<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Middleware\SecureAccountSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Notifications\AdminPasswordChangedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AuthController extends Controller
{
    public function loginPage()
    {
        return $this->showLogin();
    }

    public function adminLoginPage()
    {
        request()->session()->reflash();
        return redirect()->route('login');
    }

    private function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->role === 'peserta' && Auth::user()->must_change_password) return redirect()->route('password.wajib');
            return redirect()->route(Auth::user()->role === 'admin' ? 'admin.dashboard' : 'peserta.dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        return $this->authenticate($request, false);
    }

    public function adminLogin(Request $request)
    {
        return $this->authenticate($request, true);
    }

    private function authenticate(Request $request, bool $adminOnly)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:180'],
            'password' => ['required', 'string'],
        ]);
        $identifier = trim($data['login']);
        $authenticated = false;

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            /* Admin ONLY: login memakai email yang terdaftar, bukan username lama. */
            $authenticated = Auth::attempt([
                'email' => mb_strtolower($identifier),
                'role' => 'admin',
                'is_active' => true,
                'password' => $data['password'],
            ]);
        } elseif (!$adminOnly) {
            /* Peserta ONLY: cari akun yang terhubung ke NIM/NISN pada data pengajuan. */
            /* Batasi 2 hasil untuk mendeteksi NIM/NISN ganda tanpa memilih akun sembarang. */
            $matchingIds = User::query()
                ->where('role', 'peserta')
                ->whereHas('pengajuan', fn ($query) => $query->where('nis_nim', $identifier))
                ->limit(2)
                ->pluck('id');

            if ($matchingIds->count() === 1) {
                $authenticated = Auth::attempt([
                    'id' => $matchingIds->first(),
                    'role' => 'peserta',
                    'is_active' => true,
                    'password' => $data['password'],
                ]);
            } elseif ($matchingIds->count() > 1) {
                /* Menolak login ambigu; admin perlu memeriksa duplikasi data peserta. */
                Log::warning('SIMPKL: terdapat NIM/NISN ganda pada akun peserta diterima.');
            }
        }

        if ($authenticated) {
            if (Auth::user()->role === 'admin') \App\Services\SimpklActivity::record('keamanan', 'Administrator masuk', Auth::user(), 'Akun');
            
            $request->session()->regenerate(true);
            SecureAccountSession::bind($request);
            if (Auth::user()->role === 'peserta' && Auth::user()->must_change_password) {
                return redirect()->route('password.wajib')->with('success', 'Admin telah mereset password Anda. Silakan tentukan password baru.');
            }
            if (Auth::user()->role === 'admin') {
                $request->session()->forget('url.intended');
                return redirect()->route('admin.dashboard');
            }
            return redirect()->intended(route('peserta.dashboard'));
        }
        \App\Services\SimpklActivity::record('keamanan', 'Percobaan masuk ditolak', null, 'Akun', 'Ditolak', null, 'Pengunjung');
        return back()->withErrors(['login' => 'Identitas masuk atau kata sandi tidak sesuai, atau akun belum aktif.'])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        Auth::guard()->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Anda telah keluar.');
    }

    public function showActivation(string $token)
    {
        $user = $this->getActivatingUser($token);
        return view('auth.activate', compact('user', 'token'));
    }

    public function activate(Request $request, string $token)
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $user = DB::transaction(function () use ($token, $data) {
            $user = $this->getActivatingUser($token, true);
            $user->update([
                'password' => Hash::make($data['password']),
                'is_active' => true,
                'activated_at' => now(),
                'activation_hash' => null,
                'activation_token' => null,
                'activation_expires_at' => null,
                'remember_token' => Str::random(60),
            ]);
            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate(true);
        SecureAccountSession::bind($request);
        return redirect()->route('peserta.dashboard')->with('success', 'Akun berhasil diaktivasi. Selamat datang!');
    }

    private function getActivatingUser(string $token, bool $lock = false): User
    {
        abort_unless((bool) preg_match('/^[A-Za-z0-9]{64}$/', $token), 404);
        $query = User::where('activation_hash', hash('sha256', $token))->where('role', 'peserta')->where('is_active', false)->whereNull('activated_at')->whereNull('manual_deactivated_at');
        if ($lock) $query->lockForUpdate();
        $user = $query->firstOrFail();
        abort_if(!$user->activation_expires_at || $user->activation_expires_at->isPast(), 410, 'Tautan aktivasi kedaluwarsa. Hubungi admin KPU.');
        return $user;
    }

    public function profile()
    {
        if (auth()->user()->role === 'peserta' && auth()->user()->must_change_password) {
            return redirect()->route('password.wajib');
        }
        return view('auth.profile');
    }

    public function updatePassword(Request $request)
    {
        abort_unless($request->user()?->role === 'peserta', 403);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $user = $request->user();
        $user->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ]);
        $request->session()->regenerate(true);
        SecureAccountSession::bind($request);
        return back()->with('success', 'Kata sandi berhasil diganti.');
    }

    /** Halaman wajib ganti password setelah admin mereset akun peserta. */
    public function requiredPasswordPage(Request $request)
    {
        abort_unless($request->user()->role === 'peserta', 403);
        if (!$request->user()->must_change_password) return redirect()->route('peserta.dashboard');
        return view('auth.required-password');
    }

    public function requiredPasswordUpdate(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'peserta' && $user->must_change_password, 403);
        $data = $request->validate([
            'temporary_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        if (!Hash::check($data['temporary_password'], $user->password)) {
            return back()->withErrors(['temporary_password' => 'Password sementara dari admin tidak sesuai.']);
        }
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password baru harus berbeda dari password sementara.']);
        }
        $user->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
            'remember_token' => \Illuminate\Support\Str::random(60),
        ]);
        $request->session()->regenerate(true);
        SecureAccountSession::bind($request);
        return redirect()->route('peserta.dashboard')->with('success', 'Password baru berhasil disimpan. Silakan gunakan password ini untuk login berikutnya.');
    }
}

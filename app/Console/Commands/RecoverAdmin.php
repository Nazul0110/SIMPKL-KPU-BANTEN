<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AdminAccountCredentials;
use App\Services\SimpklActivity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecoverAdmin extends Command
{
    protected $signature = 'simpkl:recover-admin';
    protected $description = 'Pemulihan darurat akun administrator oleh pengelola server berwenang';

    public function handle(): int
    {
        if (!$this->input->isInteractive()) return self::FAILURE;
        $admins = User::where('role', 'admin')->limit(2)->get();
        if ($admins->count() !== 1) {
            $this->error('Pemulihan ini memerlukan tepat satu akun administrator. Hubungi pengelola database.');
            return self::FAILURE;
        }
        $admin = $admins->first();
        $this->warn('Pemulihan darurat hanya untuk petugas IT berwenang. Sesi dan token pemulihan lama dibatalkan.');
        $email = mb_strtolower(trim((string) $this->ask('Email administrator baru atau email yang masih dapat diakses')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180 || User::where('email', $email)->where('id', '!=', $admin->id)->exists()) {
            $this->error('Email tidak valid atau telah digunakan.');
            return self::FAILURE;
        }
        $password = (string) $this->secret('Kata sandi baru (minimal 12 karakter, huruf dan angka)', false);
        $confirm = (string) $this->secret('Ulangi kata sandi baru', false);
        if (mb_strlen($password) < 12 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password) || !hash_equals($password, $confirm)) {
            $this->error('Kata sandi tidak memenuhi ketentuan atau tidak cocok.');
            return self::FAILURE;
        }
        if (!$this->confirm('Pulihkan akun administrator yang sudah ada?', false)) return self::FAILURE;
        DB::transaction(function () use ($admin, $email, $password) {
            $locked = User::whereKey($admin->id)->where('role', 'admin')->lockForUpdate()->firstOrFail();
            $locked->is_active = true;
            AdminAccountCredentials::apply($locked, $email, $password);
            SimpklActivity::record('keamanan', 'Pemulihan darurat administrator melalui terminal', null, 'Akun #'.$locked->id, 'Berhasil', null, 'Pengelola server');
        });
        $this->info('Akun administrator dipulihkan. Gunakan email dan kata sandi baru.');
        return self::SUCCESS;
    }
}

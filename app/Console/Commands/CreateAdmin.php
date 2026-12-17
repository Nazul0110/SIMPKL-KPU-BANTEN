<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'simpkl:create-admin';
    protected $description = 'Buat akun admin dengan email (tanpa meminta username)';

    public function handle(): int
    {
        $this->info('Membuat admin SIMPKL. Login admin hanya menggunakan EMAIL.');
        if (User::where('role', 'admin')->exists()) {
            $this->warn('Akun admin sudah ada. Untuk mengganti email tanpa mengganti password, gunakan php artisan simpkl:set-admin-email.');
            if (!$this->confirm('Tetap ingin membuat admin tambahan?', false)) {
                return self::SUCCESS;
            }
        }

        $email = mb_strtolower(trim((string) $this->ask('Email admin untuk LOGIN')));
        if (!$email || strlen($email) > 180 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email admin wajib diisi dan harus valid.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('Email sudah terdaftar. Tidak ada akun baru yang dibuat.');
            return self::FAILURE;
        }
        $name = trim((string) $this->ask('Nama admin', 'Admin KPU Banten'));
        $password = (string) $this->secret('Kata sandi admin (minimal 8 karakter, huruf dan angka)');
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $this->error('Password terlalu lemah.');
            return self::FAILURE;
        }
        do {
            $internalUsername = 'adm-'.Str::lower(Str::random(12));
        } while (User::where('username', $internalUsername)->exists());

        User::create([
            'username' => $internalUsername, /* Kolom lama tetap dibutuhkan database, tidak untuk login admin. */
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->info('Admin berhasil dibuat. Login hanya dengan email '.$email);
        return self::SUCCESS;
    }
}

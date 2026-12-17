<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\AdminAccountCredentials;
use App\Services\SimpklActivity;

class SetAdminEmail extends Command
{
    protected $signature = 'simpkl:set-admin-email';
    protected $description = 'Ubah email login admin tanpa perlu username atau mengganti password';

    public function handle(): int
    {
        $this->info('Atur Email Login Admin SIMPKL (tanpa username)');
        $admins = User::query()->where('role', 'admin')->orderBy('id')->get();
        if ($admins->isEmpty()) {
            $this->error('Belum ada akun admin. Jalankan php artisan simpkl:create-admin.');
            return self::FAILURE;
        }
        if ($admins->count() === 1) {
            $admin = $admins->first();
        } else {
            $this->table(['ID', 'Nama Admin', 'Email Login'], $admins->map(fn (User $u) => [$u->id, $u->name, $u->email ?: '(belum ada)'])->all());
            $id = (int) $this->ask('Pilih ID admin yang akan diganti emailnya');
            $admin = $admins->firstWhere('id', $id);
            if (!$admin) {
                $this->error('ID admin tidak ditemukan.');
                return self::FAILURE;
            }
        }

        $this->line('Akun admin: '.$admin->name);
        $this->line('Email lama: '.($admin->email ?: '(belum ada)'));
        $email = mb_strtolower(trim((string) $this->ask('Email baru untuk login & reset password', $admin->email ?: '')));
        if (!$email || strlen($email) > 180 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Alamat email tidak valid.');
            return self::FAILURE;
        }
        if (User::query()->where('email', $email)->where('id', '!=', $admin->id)->exists()) {
            $this->error('Email sudah digunakan akun lain.');
            return self::FAILURE;
        }
        if (!$this->confirm('Gunakan '.$email.' untuk login dan reset password admin?', false)) {
            $this->warn('Tidak ada perubahan.');
            return self::SUCCESS;
        }
        DB::transaction(function () use ($admin, $email) {
            $locked = User::whereKey($admin->id)->where('role', 'admin')->lockForUpdate()->firstOrFail();
            AdminAccountCredentials::apply($locked, $email, null);
        });
        SimpklActivity::record('keamanan', 'Email administrator diubah melalui terminal', $admin, 'Akun');
        $this->info('BERHASIL: email login admin diperbarui menjadi '.$email);
        $this->line('Password dan data lain tidak berubah. Username internal tetap disimpan hanya demi kompatibilitas.');
        return self::SUCCESS;
    }
}

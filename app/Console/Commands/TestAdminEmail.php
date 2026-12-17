<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestAdminEmail extends Command
{
    protected $signature = 'simpkl:test-email-admin';
    protected $description = 'Uji kirim email SMTP ke alamat admin yang terdaftar';

    public function handle(): int
    {
        if (config('mail.default') !== 'smtp') {
            $this->error('MAIL_MAILER belum smtp. Konfigurasikan .env terlebih dahulu.');
            return self::FAILURE;
        }
        if (!config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password')) {
            $this->error('MAIL_USERNAME / MAIL_PASSWORD belum diisi di .env.');
            return self::FAILURE;
        }
        $admins = User::where('role', 'admin')->where('is_active', true)->whereNotNull('email')->orderBy('id')->get();
        if ($admins->isEmpty()) {
            $this->error('Belum ada admin dengan email login.');
            return self::FAILURE;
        }
        if ($admins->count() === 1) {
            $admin = $admins->first();
        } else {
            $this->table(['ID', 'Nama Admin', 'Email'], $admins->map(fn ($u) => [$u->id, $u->name, $u->email])->all());
            $admin = $admins->firstWhere('id', (int) $this->ask('ID admin tujuan uji email'));
            if (!$admin) {
                $this->error('Admin tidak ditemukan.');
                return self::FAILURE;
            }
        }
        $this->info('Tujuan email uji: '.$admin->email);
        if (!$this->confirm('Kirim email uji ke alamat ini sekarang?', false)) return self::SUCCESS;
        try {
            Mail::raw('Email ini adalah tes koneksi SMTP SIMPKL KPU Banten. Tidak ada password atau tautan sensitif.', function ($m) use ($admin) {
                $m->to($admin->email)->subject('Tes Email SIMPKL KPU Banten');
            });
        } catch (Throwable $e) {
            Log::error('SIMPKL: test SMTP gagal', ['exception_type' => get_class($e)]);
            $this->error('Email gagal dikirim. Pastikan App Password Gmail, SMTP, koneksi internet dan konfigurasi PHP benar.');
            return self::FAILURE;
        }
        $this->info('SMTP menerima permintaan kirim. Cek Inbox dan Spam.');
        return self::SUCCESS;
    }
}

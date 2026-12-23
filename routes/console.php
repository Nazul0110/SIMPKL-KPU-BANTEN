<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('simpkl:info', function () {
    $this->comment('SIMPKL KPU Banten - status lingkungan');
    $this->line('Mode WA: '.config('simpkl.wa.driver'));
    $this->line('Database: '.config('database.connections.mysql.database'));
})->purpose('Melihat pengaturan dasar SIMPKL');

\Illuminate\Support\Facades\Schedule::call(function () {
    \Illuminate\Support\Facades\Cache::store('file')->put('simpkl-wa-scheduler-heartbeat-v6523', time(), now()->addDay());
})->name('simpkl-wa-scheduler-heartbeat-v6523')->everyMinute();

\Illuminate\Support\Facades\Schedule::command('simpkl:wa-run')->everyMinute()->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('simpkl:wa-receipts')->everyMinute()->withoutOverlapping(5);


Artisan::command('simpkl:wa-templates-v657 {--restore}', function () {
    return \App\Services\WhatsAppTemplateUpgrade657::run((bool)$this->option('restore'), $this);
})->purpose('Pembaruan / pemulihan template WhatsApp v6.5.7');

Artisan::command('simpkl:wa-recover', function () {
    $this->line('Koneksi WA: '.app(\App\Services\WahaRecovery::class)->tick());
})->purpose('Pulihkan sesi WAHA tanpa logout atau penghapusan sesi');
\Illuminate\Support\Facades\Schedule::command('simpkl:wa-recover')->everyMinute()->withoutOverlapping(2);

Artisan::command('simpkl:portal-url {url?}', function () {
    $url=$this->argument('url');
    if ($url===null) {
        $setting=\App\Models\WhatsAppSetting::query()->find(1);
        $current=\App\Services\SimpklPortalUrl::base($setting?->public_url);
        $this->line($current ?: 'Alamat portal HTTPS belum diatur.');
        return $current ? 0 : 1;
    }
    $url=trim((string)$url);
    if (!\App\Services\SimpklPortalUrl::valid($url)) {
        $this->error('Alamat HTTPS portal tidak valid. Gunakan domain portal SIMPKL, bukan localhost.');
        return 1;
    }
    $effective = \App\Services\SimpklPortalUrl::base($url);
    if (!$effective || rtrim($url, '/') !== $effective) {
        $this->error('Alamat tidak dapat digunakan. Periksa APP_URL HTTPS dan cache konfigurasi. Alamat jaringan privat hanya untuk pengembangan lokal.');
        return 1;
    }
    $setting=\App\Models\WhatsAppSetting::active();
    $setting->public_url=rtrim($url,'/');
    $setting->saveOrFail();
    $this->info('Alamat portal tersimpan: '.$setting->public_url);
    return 0;
})->purpose('Lihat atau atur alamat HTTPS portal SIMPKL dari terminal');

Artisan::command('simpkl:audit-integritas', function () {
    $this->info('SIMPKL - Pemeriksaan Integritas Data (baca saja)');
    try {
        $issues = \App\Services\DataIntegrityAudit::run(function (string $label, int $count) {
            $this->line(($count === 0 ? '[OK] ' : '[PERIKSA] ').$label.': '.$count);
        });
        $this->line('Jumlah kategori yang perlu diperiksa: '.$issues);
        $this->line('Tidak ada data yang diubah atau dihapus. Hasil ini bukan verifikasi backup.');
        return $issues === 0 ? 0 : 2;
    } catch (\Throwable $e) {
        $this->error('Pemeriksaan tidak selesai. Periksa koneksi, skema, dan penyimpanan.');
        return 1;
    }
})->purpose('Pemeriksaan baca-saja atas indeks unik, duplikasi, relasi, dan referensi berkas');

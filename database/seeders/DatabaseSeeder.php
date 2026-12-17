<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // SIMPKL tidak membuat admin dengan password bawaan.
        // Buat akun admin secara interaktif: php artisan simpkl:create-admin
        $this->command?->info('Seeder SIMPKL selesai. Akun admin dibuat melalui: php artisan simpkl:create-admin');
    }
}

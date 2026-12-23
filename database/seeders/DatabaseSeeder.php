<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info(
            'Seeder SIMPKL selesai. Akun admin dibuat melalui: php artisan simpkl:create-admin'
        );
    }
}

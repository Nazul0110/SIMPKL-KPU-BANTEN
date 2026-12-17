<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['jadwal_absensi_aturan', 'hari_kerja_khusus_simpkl'] as $name) {
            if (!Schema::hasColumn($name, 'jam_buka')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->string('jam_buka', 5)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Kolom jam pembukaan dipertahankan agar jadwal tersimpan tidak hilang. Gunakan rollback file paket.');
    }
};

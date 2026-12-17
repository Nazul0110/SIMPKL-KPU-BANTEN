<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->boolean('lupa_absen_masuk')->default(false);
            $table->text('laporan_kegiatan')->nullable();
            $table->string('foto_kegiatan', 255)->nullable();
        });
        // Nilai toleransi yang sudah disimpan admin sengaja tidak diubah.
    }

    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->dropColumn(['lupa_absen_masuk', 'laporan_kegiatan', 'foto_kegiatan']);
        });
    }
};

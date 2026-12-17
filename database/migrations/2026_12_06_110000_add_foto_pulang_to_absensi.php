<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('absensi', 'foto_pulang')) {
            Schema::table('absensi', fn (Blueprint $table) => $table->string('foto_pulang')->nullable());
        }
    }
    public function down(): void
    {
        if (Schema::hasColumn('absensi', 'foto_pulang')) {
            if (\Illuminate\Support\Facades\DB::table('absensi')->whereNotNull('foto_pulang')->exists()) {
                throw new \RuntimeException('Foto pulang masih tersimpan. Migrasi tidak dapat dibatalkan.');
            }
            Schema::table('absensi', fn (Blueprint $table) => $table->dropColumn('foto_pulang'));
        }
    }
};

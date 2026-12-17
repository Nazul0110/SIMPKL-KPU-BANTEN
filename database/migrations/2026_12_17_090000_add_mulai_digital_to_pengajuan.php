<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('pengajuan_magang', 'mulai_digital')) {
            Schema::table('pengajuan_magang', fn (Blueprint $table) => $table->date('mulai_digital')->nullable());
        }
    }
    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('pengajuan_magang')->whereNotNull('mulai_digital')->exists()) {
            throw new \RuntimeException('Data transisi sudah digunakan. Jangan hapus kolom tanpa pemulihan backup yang disetujui.');
        }
        Schema::table('pengajuan_magang', fn (Blueprint $table) => $table->dropColumn('mulai_digital'));
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hari_kerja_khusus_simpkl', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('nama',120);
            $table->string('jam_masuk',5);
            $table->string('jam_pulang',5);
            $table->unsignedSmallInteger('toleransi_menit');
            $table->timestamps();
        });
    }
    public function down(): void
    {
        if (DB::table('hari_kerja_khusus_simpkl')->exists()) throw new RuntimeException('Hari kerja khusus masih tersimpan. Rollback ditolak.');
        Schema::dropIfExists('hari_kerja_khusus_simpkl');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jadwal_absensi_aturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 50);
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari')->nullable();
            $table->date('mulai');
            $table->date('selesai')->nullable();
            $table->string('jam_masuk', 5);
            $table->string('jam_pulang', 5);
            $table->unsignedSmallInteger('toleransi_menit');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unique(['kunci', 'mulai'], 'jadwal_aturan_kunci_mulai_unique');
            $table->index(['user_id', 'mulai', 'selesai'], 'jadwal_aturan_peserta_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_absensi_aturan');
    }
};

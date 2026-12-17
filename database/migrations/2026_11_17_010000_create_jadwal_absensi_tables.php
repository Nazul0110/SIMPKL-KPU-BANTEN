<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pengaturan_waktu_absensi', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 10)->unique(); // PKL atau Magang
            $table->string('jam_masuk', 5);
            $table->string('jam_pulang', 5);
            $table->unsignedTinyInteger('toleransi_menit')->default(0);
            $table->boolean('kompensasi_otomatis')->default(false);
            $table->timestamps();
        });

        Schema::create('jadwal_khusus_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('jam_masuk', 5);
            $table->string('jam_pulang', 5);
            $table->boolean('kompensasi_otomatis')->default(false);
            $table->string('alasan', 500);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'tanggal_mulai', 'tanggal_selesai'], 'jadwal_khusus_periode_idx');
        });

        Schema::create('riwayat_perubahan_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 60);
            $table->string('target', 120);
            $table->longText('sebelum')->nullable();
            $table->longText('sesudah')->nullable();
            $table->timestamps();
        });

        Schema::table('absensi', function (Blueprint $table) {
            $table->string('jadwal_masuk', 5)->nullable();
            $table->string('jadwal_pulang', 5)->nullable();
            $table->dateTime('pulang_wajib_pada')->nullable();
            $table->unsignedInteger('menit_terlambat')->nullable();
            $table->unsignedInteger('menit_kurang')->nullable();
            $table->boolean('kompensasi_diterapkan')->nullable();
            $table->string('sumber_jadwal', 30)->nullable();
        });

        $now = now();
        DB::table('pengaturan_waktu_absensi')->insert([
            ['jenis' => 'PKL', 'jam_masuk' => '08:00', 'jam_pulang' => '16:00', 'toleransi_menit' => 0, 'kompensasi_otomatis' => false, 'created_at' => $now, 'updated_at' => $now],
            ['jenis' => 'Magang', 'jam_masuk' => '08:00', 'jam_pulang' => '16:00', 'toleransi_menit' => 0, 'kompensasi_otomatis' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->dropColumn([
                'jadwal_masuk','jadwal_pulang','pulang_wajib_pada',
                'menit_terlambat','menit_kurang','kompensasi_diterapkan','sumber_jadwal',
            ]);
        });
        Schema::dropIfExists('riwayat_perubahan_jadwal');
        Schema::dropIfExists('jadwal_khusus_peserta');
        Schema::dropIfExists('pengaturan_waktu_absensi');
    }
};

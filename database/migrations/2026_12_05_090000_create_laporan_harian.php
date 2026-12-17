<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('pengaturan_waktu_absensi', 'jam_laporan')) {
            Schema::table('pengaturan_waktu_absensi', function (Blueprint $table) {
                $table->string('jam_laporan', 5)->default('09:00');
            });
        }
        if (!Schema::hasTable('laporan_harian')) {
            Schema::create('laporan_harian', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->date('tanggal');
                $table->text('laporan_kegiatan')->nullable();
                $table->string('foto_kegiatan')->nullable();
                $table->dateTime('final_pada')->nullable();
                $table->timestamps();
                $table->unique(['user_id','tanggal']);
                $table->index('tanggal');
            });
        }
    }
    public function down(): void
    {
        throw new RuntimeException('Laporan kegiatan tidak boleh dihapus melalui rollback migrasi.');
    }
};

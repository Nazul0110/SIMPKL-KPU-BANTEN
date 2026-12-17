<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sertifikat_pengajuan', function(Blueprint $t) {
            $t->id();
            $t->foreignId('pengajuan_id')->unique()->constrained('pengajuan_magang')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 20)->default('diajukan');
            $t->dateTime('requested_at');
            $t->string('nomor_surat', 150)->nullable()->unique();
            $t->date('tanggal_terbit')->nullable();
            $t->string('tempat_terbit', 100)->nullable();
            $t->string('pejabat_nama', 150)->nullable();
            $t->string('pejabat_jabatan', 120)->nullable();
            $t->string('pejabat_nip', 50)->nullable();
            $t->dateTime('issued_at')->nullable();
            $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status','created_at']);
        });
    }
    public function down(): void {Schema::dropIfExists('sertifikat_pengajuan');}
};

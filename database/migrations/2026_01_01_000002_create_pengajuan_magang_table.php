<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pengajuan_magang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->nullable()->unique();
            $table->string('nama');
            $table->string('nis_nim', 50);
            $table->enum('jenis', ['PKL', 'Magang']);
            $table->string('instansi_pendidikan');
            $table->string('jurusan');
            $table->string('email')->nullable();
            $table->string('whatsapp', 20);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->text('alasan')->nullable();
            $table->string('surat_pengantar');
            $table->enum('status', ['menunggu', 'revisi', 'diterima', 'ditolak'])->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->timestamp('consent_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'tanggal_mulai']);
        });
    }
    public function down(): void { Schema::dropIfExists('pengajuan_magang'); }
};

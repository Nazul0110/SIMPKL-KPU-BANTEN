<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_magang')->cascadeOnDelete();
            $table->string('jenis', 24);
            $table->string('nomor', 20);
            $table->enum('status', ['simulasi', 'terkirim_ke_api', 'gagal']);
            $table->string('message_id')->nullable();
            $table->string('pesan_error', 600)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('whatsapp_logs'); }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('whatsapp_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('session', 80)->default('default');
            $table->string('sender_number', 22)->nullable();
            $table->text('api_key_encrypted')->nullable();
            $table->string('public_url', 255)->nullable();
            $table->text('template_pengajuan')->nullable();
            $table->text('template_diterima')->nullable();
            $table->text('template_ditolak')->nullable();
            $table->text('template_revisi')->nullable();
            $table->text('template_terlambat')->nullable();
            $table->timestamps();
        });
        Schema::create('whatsapp_delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->nullable()->constrained('pengajuan_magang')->nullOnDelete();
            $table->foreignId('absensi_id')->nullable()->constrained('absensi')->nullOnDelete();
            $table->string('jenis', 40);
            $table->string('nomor', 20);
            $table->string('sender_number', 22)->nullable();
            $table->string('session', 80);
            $table->string('status', 24);
            $table->string('dedup_key', 100)->nullable()->unique();
            $table->string('pesan_error', 350)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_delivery_logs');
        Schema::dropIfExists('whatsapp_settings');
    }
};

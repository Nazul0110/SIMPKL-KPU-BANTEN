<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('simpkl_activity_events', function (Blueprint $table) {
            $table->id();
            $table->string('category', 24);
            $table->string('action', 120);
            $table->string('actor', 180);
            $table->string('subject', 180)->default('—');
            $table->string('status', 32)->default('Berhasil');
            $table->unsignedBigInteger('reset_log_ref')->nullable()->unique();
            $table->timestamp('created_at');
            $table->index(['category', 'created_at', 'id']);
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('Arsip aktivitas tidak dihapus otomatis.');
    }
};

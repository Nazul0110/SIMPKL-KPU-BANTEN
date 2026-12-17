<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('sertifikat_revisi')) return;
        Schema::create('sertifikat_revisi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sertifikat_id')->constrained('sertifikat_pengajuan')->cascadeOnDelete();
            $t->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('alasan',500);
            $t->json('sebelum'); $t->json('sesudah');
            $t->timestamp('created_at');
            $t->index(['sertifikat_id','id']);
        });
    }
    public function down(): void { Schema::dropIfExists('sertifikat_revisi'); }
};

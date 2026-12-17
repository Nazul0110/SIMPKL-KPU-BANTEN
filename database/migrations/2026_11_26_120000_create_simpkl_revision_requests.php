<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('simpkl_revision_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_magang')->cascadeOnDelete();
            $table->string('nonce',64)->unique();
            $table->json('fields');
            $table->text('note');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->json('changes')->nullable();
            $table->timestamps();
            $table->index(['pengajuan_id','submitted_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('simpkl_revision_requests'); }
};

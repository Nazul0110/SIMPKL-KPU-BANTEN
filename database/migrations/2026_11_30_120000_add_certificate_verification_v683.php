<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('sertifikat_pengajuan','pejabat_pangkat')) Schema::table('sertifikat_pengajuan', function(Blueprint $t) { $t->string('pejabat_pangkat',100)->nullable(); });
        if (!Schema::hasTable('sertifikat_verifikasi')) Schema::create('sertifikat_verifikasi', function(Blueprint $t) {
            $t->foreignId('sertifikat_id')->primary()->constrained('sertifikat_pengajuan')->cascadeOnDelete();
            $t->string('token',32)->unique();
            $t->json('payload');
            $t->timestamps();
        });
        if (!Schema::hasTable('sertifikat_pengaturan')) Schema::create('sertifikat_pengaturan', function(Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->string('nama',150);
            $t->string('pangkat',100)->nullable();
            $t->string('nip',50)->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('sertifikat_verifikasi')->exists()) throw new \RuntimeException('Sertifikat verifikasi sudah terbit. Jangan hapus data penerbitan.');
        Schema::dropIfExists('sertifikat_pengaturan');
        Schema::dropIfExists('sertifikat_verifikasi');
        if (Schema::hasColumn('sertifikat_pengajuan','pejabat_pangkat')) Schema::table('sertifikat_pengajuan',function(Blueprint $t){$t->dropColumn('pejabat_pangkat');});
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('pengajuan_magang', 'whatsapp_alternatif')) {
            Schema::table('pengajuan_magang', function (Blueprint $table) {
                $table->string('whatsapp_alternatif', 25)->nullable();
            });
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('Kolom kontak alternatif dipertahankan untuk melindungi data. Gunakan rollback kode.');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('absensi', 'foto_masuk')) {
            Schema::table('absensi', function (Blueprint $table) {
                $table->string('foto_masuk', 255)->nullable()->after('jam_masuk');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('absensi', 'foto_masuk')) {
            Schema::table('absensi', function (Blueprint $table) {
                $table->dropColumn('foto_masuk');
            });
        }
    }
};

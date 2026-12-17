<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('pengaturan_geolokasi')) {
            Schema::create('pengaturan_geolokasi', function (Blueprint $table) {
                $table->id();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->unsignedSmallInteger('radius_meter');
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
        Schema::table('absensi', function (Blueprint $table) {
            if (!Schema::hasColumn('absensi', 'geo_masuk_latitude')) {
                $table->decimal('geo_masuk_latitude', 10, 7)->nullable();
                $table->decimal('geo_masuk_longitude', 10, 7)->nullable();
                $table->unsignedSmallInteger('geo_masuk_akurasi_meter')->nullable();
                $table->unsignedInteger('geo_masuk_jarak_meter')->nullable();
                $table->unsignedSmallInteger('geo_masuk_radius_meter')->nullable();
                $table->decimal('geo_pulang_latitude', 10, 7)->nullable();
                $table->decimal('geo_pulang_longitude', 10, 7)->nullable();
                $table->unsignedSmallInteger('geo_pulang_akurasi_meter')->nullable();
                $table->unsignedInteger('geo_pulang_jarak_meter')->nullable();
                $table->unsignedSmallInteger('geo_pulang_radius_meter')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Tidak menghapus data lokasi / absensi saat rollback kode.
    }
};

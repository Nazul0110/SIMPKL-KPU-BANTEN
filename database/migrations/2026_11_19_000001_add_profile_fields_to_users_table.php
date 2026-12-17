<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'profile_photo_path')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('profile_photo_path')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'profile_phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('profile_phone', 24)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'profile_photo_path')) $table->dropColumn('profile_photo_path');
            if (Schema::hasColumn('users', 'profile_phone')) $table->dropColumn('profile_phone');
        });
    }
};

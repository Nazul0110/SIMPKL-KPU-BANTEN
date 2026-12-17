<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_settings') && !Schema::hasColumn('whatsapp_settings', 'display_name')) {
            Schema::table('whatsapp_settings', function (Blueprint $table) {
                $table->string('display_name', 90)->default('SIMPKL KPU Provinsi Banten');
            });
        }
    }
    public function down(): void
    {
        if (Schema::hasTable('whatsapp_settings') && Schema::hasColumn('whatsapp_settings', 'display_name')) {
            Schema::table('whatsapp_settings', fn (Blueprint $table) => $table->dropColumn('display_name'));
        }
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_settings') && !Schema::hasColumn('whatsapp_settings', 'history_archive_cleared_until')) {
            Schema::table('whatsapp_settings', function (Blueprint $table) {
                $table->timestamp('history_archive_cleared_until')->nullable();
            });
        }
    }
    public function down(): void
    {
        if (Schema::hasTable('whatsapp_settings') && Schema::hasColumn('whatsapp_settings', 'history_archive_cleared_until')) {
            Schema::table('whatsapp_settings', function (Blueprint $table) {
                $table->dropColumn('history_archive_cleared_until');
            });
        }
    }
};

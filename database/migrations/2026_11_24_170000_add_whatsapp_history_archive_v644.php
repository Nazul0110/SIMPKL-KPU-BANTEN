<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_settings') && !Schema::hasColumn('whatsapp_settings', 'history_visible_from')) {
            Schema::table('whatsapp_settings', function (Blueprint $table) {
                $table->timestamp('history_visible_from')->nullable();
            });
        }
    }
    public function down(): void
    {
        if (Schema::hasTable('whatsapp_settings') && Schema::hasColumn('whatsapp_settings', 'history_visible_from')) {
            Schema::table('whatsapp_settings', function (Blueprint $table) {
                $table->dropColumn('history_visible_from');
            });
        }
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        foreach (['whatsapp_logs','whatsapp_delivery_logs'] as $name) {
            Schema::table($name,function(Blueprint $t) use ($name) {
                if ($name==='whatsapp_logs') {
                    $t->string('session',80)->nullable();
                    $t->string('sender_number',22)->nullable();
                }
                $t->string('waha_message_id',250)->nullable();
                $t->smallInteger('waha_ack')->nullable();
                $t->timestamp('waha_checked_at')->nullable();
                $t->index(['status','waha_checked_at'],'wa651_'.$name.'_poll');
            });
        }
    }
    public function down(): void {
        foreach (['whatsapp_logs','whatsapp_delivery_logs'] as $name) {
            Schema::table($name,function(Blueprint $t) use ($name) {
                $t->dropIndex('wa651_'.$name.'_poll');
                $t->dropColumn(['waha_message_id','waha_ack','waha_checked_at']);
                if ($name==='whatsapp_logs') $t->dropColumn(['session','sender_number']);
            });
        }
    }
};

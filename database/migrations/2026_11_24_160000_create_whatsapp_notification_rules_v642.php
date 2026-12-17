<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Services\WhatsAppNotificationCatalog;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('whatsapp_notification_rules', function (Blueprint $t) {
            $t->id();$t->string('type',50)->unique();$t->boolean('enabled')->default(false);
            $t->text('message');$t->string('send_time',5)->nullable();$t->timestamps();
        });
        $types=WhatsAppNotificationCatalog::defaults();
        $times=WhatsAppNotificationCatalog::timeTypes();
        foreach ($types as $type=>$message) {
            // Existing 5 retain existing enable behaviour, new 14 start OFF.
            $legacy=in_array($type, WhatsAppNotificationCatalog::legacyTypes(), true);
            if ($legacy && Schema::hasTable('whatsapp_settings')) {
                $custom=DB::table('whatsapp_settings')->where('id',1)->value('template_'.$type);
                if (is_string($custom) && trim($custom)!=='') $message=$custom;
            }
            DB::table('whatsapp_notification_rules')->insert([
                'type'=>$type,'message'=>$message,'enabled'=>$legacy,
                'send_time'=>$times[$type]??null,'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
        Schema::table('whatsapp_delivery_logs', function (Blueprint $t) {
            $t->text('message_body')->nullable();
        });
    }
    public function down(): void
    {
        if (Schema::hasTable('whatsapp_delivery_logs') && Schema::hasColumn('whatsapp_delivery_logs','message_body')) {
            Schema::table('whatsapp_delivery_logs', fn(Blueprint $t)=>$t->dropColumn('message_body'));
        }
        Schema::dropIfExists('whatsapp_notification_rules');
    }
};

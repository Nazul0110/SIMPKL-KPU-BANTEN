<?php
namespace App\Http\Controllers;

use App\Models\PengajuanMagang;
use App\Models\Absensi;
use App\Models\PengajuanIzin;
use App\Models\SertifikatPengajuan;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppLog;
use App\Models\WhatsAppDeliveryLog;
use App\Services\WahaRecovery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class AdminSidebarIndicatorController extends Controller
{
    public function __invoke(Request $request, WahaRecovery $recovery)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        /* Read only: do not start/restart a session or process any queued message here. */
        $counts = [
            'applications' => PengajuanMagang::where('status', 'menunggu')->count(),
            'leave' => PengajuanIzin::where('status', 'menunggu')->count(),
            'certificates' => SertifikatPengajuan::where('status', 'diajukan')->count(),
            'whatsapp' => 0,
        ];
        $date = now(config('app.timezone', 'Asia/Jakarta'))->toDateString();
        $entryIds = Absensi::query()->whereDate('tanggal', $date)->whereNotNull('jam_masuk')
            ->whereHas('user', fn ($q) => $q->where('role', 'peserta')->where('is_active', true)
                ->whereHas('pengajuan', fn ($p) => $p->where('status', 'diterima')
                    ->pencatatanPada($date)))
            ->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
        $setting = WhatsAppSetting::query()->find(1);
        $connection = 'unknown';
        if ($setting) {
            foreach ([WhatsAppLog::class, WhatsAppDeliveryLog::class] as $model) {
                $query = $model::query()->where(function ($query) {
                    $query->where('status', 'gagal')->orWhere(function ($query) {
                        $query->where('status', 'terkirim_ke_api')->where('waha_ack', -1);
                    });
                });
                if ($setting->history_visible_from !== null) {
                    $query->where('created_at', '>=', $setting->history_visible_from);
                }
                $counts['whatsapp'] += $query->count();
            }
            if ($setting->sender_number && $setting->session) {
                $cache = Cache::store('file');
                $key = 'simpkl-sidebar-6518-'.hash('sha256', $setting->session.'|'.$setting->sender_number);
                $connection = $cache->get($key, 'unknown');
                if ($connection === 'unknown') {
                    $lock = $cache->lock($key.'-lock', 15);
                    if ($lock->get()) {
                        try {
                            $connection = $cache->get($key, 'unknown');
                            if ($connection === 'unknown') {
                                $state = $recovery->state($setting);
                                $connection = $state['connected'] ? 'connected' : 'disconnected';
                                $cache->put($key, $connection, 30);
                            }
                        } finally { $lock->release(); }
                    }
                }
            }
        }
        return response()->json(['counts' => $counts, 'connection' => $connection, 'attendance' => ['date' => $date, 'entry_ids' => $entryIds]])
            ->header('Cache-Control', 'private, no-store');
    }
}

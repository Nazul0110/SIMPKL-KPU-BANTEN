<?php

namespace App\Services;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

final class ActivityArchiveCleanup
{
    public const CATEGORY = 'arsip_internal';
    public const KEY_ONLY = 'arsip_dihapus';
    public const LIMIT = 10000;
    private const TABS = ['administrasi','pengaturan','keamanan','whatsapp'];

    public static function period(string $week): array
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $week);
        if (!$date || $date->format('Y-m-d') !== $week || $date->format('N') !== '1') {
            throw new \InvalidArgumentException('Periode harus dimulai pada Senin.');
        }
        return [$week.' 00:00:00', $date->modify('+7 days')->format('Y-m-d H:i:s')];
    }

    public static function targets(string $tab): array
    {
        if (!in_array($tab, self::TABS, true)) throw new \InvalidArgumentException('Kategori tidak valid.');
        return match ($tab) {
            'administrasi' => ['simpkl_activity_events'],
            'pengaturan' => ['simpkl_activity_events','riwayat_perubahan_jadwal'],
            'keamanan' => ['simpkl_activity_events','password_reset_logs'],
            'whatsapp' => ['whatsapp_delivery_logs','whatsapp_logs'],
        };
    }

    public static function eligible(Builder $query, string $table, string $tab, string $start, string $end, string $cutoff): Builder
    {
        if (!in_array($table, self::targets($tab), true)) throw new \InvalidArgumentException('Tabel tidak valid.');
        $query->where('created_at', '>=', $start)->where('created_at', '<', $end)->where('created_at', '<', $cutoff);
        if ($table === 'simpkl_activity_events') $query->where('category', $tab);
        if ($tab === 'whatsapp') {
            ActivityWeek::partition($query, true, $cutoff);
            $query->whereIn('status', $table === 'whatsapp_logs' ? ['simulasi','terkirim_ke_api','gagal'] : ['simulasi','terkirim_ke_api','gagal','dilewati']);
        }
        return $query;
    }

    public static function keyOnlyValues(): array
    {
        return ['pengajuan_id'=>null,'absensi_id'=>null,'jenis'=>self::KEY_ONLY,'nomor'=>'','sender_number'=>null,'session'=>'',
            'status'=>self::KEY_ONLY,'pesan_error'=>null,'message_body'=>null,'waha_message_id'=>null,'waha_ack'=>null,'waha_checked_at'=>null,
            'created_at'=>null,'updated_at'=>null];
    }

    public static function purge(ConnectionInterface $db, string $tab, string $week, string $cutoff): int
    {
        [$start,$end] = self::period($week);
        if ($start >= $cutoff) throw new \InvalidArgumentException('Pekan ini belum memiliki arsip.');
        if ($db->transactionLevel() < 1) throw new \LogicException('Penghapusan membutuhkan transaksi.');
        $sets = [];
        $count = 0;
        foreach (self::targets($tab) as $table) {
            $columns = $table === 'whatsapp_delivery_logs' ? ['id','dedup_key'] : ['id'];
            $records = self::eligible($db->table($table), $table, $tab, $start, $end, $cutoff)
                ->orderBy('id')->limit(self::LIMIT + 1 - $count)->lockForUpdate()->get($columns);
            $count += $records->count();
            if ($count > self::LIMIT) throw new \InvalidArgumentException('Periode melebihi 10.000 catatan. Hubungi pengelola sistem.');
            $sets[$table] = $records;
        }
        foreach ($sets as $table => $records) {
            foreach ($records->chunk(200) as $chunk) {
                $keys = $table === 'whatsapp_delivery_logs' ? $chunk->filter(fn ($r) => $r->dedup_key !== null) : $chunk->take(0);
                $delete = $chunk->reject(fn ($r) => $table === 'whatsapp_delivery_logs' && $r->dedup_key !== null);
                if ($keys->isNotEmpty()) {
                    $changed = self::eligible($db->table($table), $table, $tab, $start, $end, $cutoff)->whereIn('id', $keys->pluck('id'))->update(self::keyOnlyValues());
                    if ($changed !== $keys->count()) throw new \RuntimeException('Riwayat berubah saat penghapusan. Coba kembali.');
                }
                if ($delete->isNotEmpty()) {
                    $changed = self::eligible($db->table($table), $table, $tab, $start, $end, $cutoff)->whereIn('id', $delete->pluck('id'))->delete();
                    if ($changed !== $delete->count()) throw new \RuntimeException('Riwayat berubah saat penghapusan. Coba kembali.');
                }
            }
        }
        $db->table('simpkl_activity_events')->where('category', self::CATEGORY)->where('action','like','bersih:'.$tab.':%')->where('subject','like',$week.'|%')->delete();
        return $count;
    }
}

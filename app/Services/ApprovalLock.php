<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Log;

final class ApprovalLock
{
    public static function run(Connection $db, callable $action): mixed
    {
        if (!in_array($db->getDriverName(), ['mysql', 'mariadb'], true) || $db->transactionLevel() !== 0) {
            throw new \RuntimeException('Koneksi persetujuan tidak tersedia.');
        }
        $key = 'simpkl.approval.'.substr(hash('sha256', $db->getDatabaseName()), 0, 40);
        $result = $db->selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$key], false);
        if ((int) ($result->acquired ?? 0) !== 1) return 'approval_busy';
        try {
            return $db->transaction(function () use ($db, $key, $action) {
                $owner = $db->selectOne('SELECT IS_USED_LOCK(?) = CONNECTION_ID() AS owned', [$key], false);
                if ((int) ($owner->owned ?? 0) !== 1) throw new \RuntimeException('Kunci persetujuan terputus.');
                return $action();
            });
        } finally {
            try {
                $db->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key], false);
            } catch (\Throwable $e) {
                Log::warning('Kunci persetujuan belum dapat dilepas.', ['jenis' => get_class($e)]);
                $db->disconnect();
            }
        }
    }
}

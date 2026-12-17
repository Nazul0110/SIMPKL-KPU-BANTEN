<?php

namespace App\Services;

final class AttendanceWall
{
    public static function project(iterable $rows, callable $photoUrl, string $timezone): array
    {
        $counts = ['active' => 0, 'masuk' => 0, 'pulang' => 0];
        $statuses = [];
        $participants = [];
        $entryIds = [];
        foreach ($rows as $row) {
            if (!$row['scheduled']) continue;
            $user = $row['u'];
            $record = $row['a'];
            $counts['active']++;
            $statuses[$row['status']] = ($statuses[$row['status']] ?? 0) + 1;
            $item = ['id' => (string) $user->id, 'name' => (string) $user->name,
                'program' => (string) ($user->pengajuan?->jenis ?? ''),
                'institution' => (string) ($user->pengajuan?->instansi_pendidikan ?? ''),
                'status' => $row['status'], 'tone' => $row['tone'], 'extra' => $row['extra']];
            foreach (['masuk', 'pulang'] as $type) {
                $item[$type] = null;
                $time = $record?->{'jam_'.$type};
                if (!$time) continue;
                $counts[$type]++;
                if ($type === 'masuk') $entryIds[] = (string) $record->id;
                $path = $record->{'foto_'.$type};
                $hasPhoto = PrivateDocument::expectedMime($path, 'absensi-'.$type) !== null;
                $item[$type] = ['id' => (string) $record->id.'-'.$type, 'type' => $type,
                    'name' => $item['name'], 'time' => $time->copy()->setTimezone(new \DateTimeZone($timezone))->format('H:i'),
                    'photo' => $hasPhoto ? $photoUrl($record->id, $type) : null,
                    'revision' => $hasPhoto ? hash('sha256', $path) : null];
            }
            $participants[] = $item;
        }
        return ['counts' => $counts, 'statuses' => $statuses, 'participants' => $participants, 'entry_ids' => array_values(array_unique($entryIds))];
    }
}

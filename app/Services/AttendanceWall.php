<?php

namespace App\Services;

final class AttendanceWall
{
    public static function project(iterable $participants, callable $photoUrl, string $timezone): array
    {
        $counts = ['active' => 0, 'masuk' => 0, 'pulang' => 0];
        $events = [];
        $entryIds = [];
        foreach ($participants as $user) {
            $counts['active']++;
            $seen = ['masuk' => false, 'pulang' => false];
            foreach ($user->absensi as $record) {
                foreach (['masuk', 'pulang'] as $type) {
                    $time = $record->{'jam_'.$type};
                    if (!$time) continue;
                    if ($type === 'masuk') $entryIds[(string) $record->id] = (string) $record->id;
                    if (!$seen[$type]) {
                        $counts[$type]++;
                        $seen[$type] = true;
                    }
                    $path = $record->{'foto_'.$type};
                    if (!PrivateDocument::expectedMime($path, 'absensi-'.$type)) continue;
                    $local = $time->copy()->setTimezone(new \DateTimeZone($timezone));
                    $events[] = [
                        'id' => (string) $record->id.'-'.$type,
                        'name' => (string) $user->name,
                        'program' => (string) ($user->pengajuan?->jenis ?? ''),
                        'institution' => (string) ($user->pengajuan?->instansi_pendidikan ?? ''),
                        'type' => $type,
                        'time' => $local->format('H:i'),
                        'timestamp' => $local->getTimestamp(),
                        'photo' => $photoUrl($record->id, $type),
                        'revision' => hash('sha256', $path),
                    ];
                }
            }
        }
        usort($events, static fn (array $a, array $b): int => ($b['timestamp'] <=> $a['timestamp']) ?: strcmp($b['id'], $a['id']));
        return ['counts' => $counts, 'events' => $events, 'entry_ids' => array_values($entryIds)];
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

final class PrivateDocument
{
    private const TYPES = [
        'surat-pengantar' => ['pdf' => 'application/pdf'],
        'absensi-pulang' => ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'],
        'absensi-masuk' => ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
        'laporan-kegiatan' => ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
        'pengajuan-izin' => ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'],
        'profile-photos' => ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
    ];

    public static function expectedMime(mixed $path, string $folder): ?string
    {
        if (!is_string($path) || !isset(self::TYPES[$folder])) return null;
        if (!preg_match('~\A'.preg_quote($folder, '~').'/[A-Za-z0-9_-]+\.([A-Za-z0-9]+)\z~D', $path, $match)) return null;
        return self::TYPES[$folder][strtolower($match[1])] ?? null;
    }

    public static function requireFile(mixed $path, string $folder): string
    {
        $expected = self::expectedMime($path, $folder);
        abort_unless($expected !== null, 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);
        $root = realpath($disk->path(''));
        $target = realpath($disk->path($path));
        abort_unless($root !== false && $target !== false && is_file($target), 404);
        $directory = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$folder.DIRECTORY_SEPARATOR;
        abort_unless(str_starts_with($target, $directory) && dirname($target).DIRECTORY_SEPARATOR === $directory, 404);
        $actual = (new \finfo(FILEINFO_MIME_TYPE))->file($target);
        abort_unless($actual === $expected, 404);
        return $expected;
    }
}

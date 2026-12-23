<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class AttendanceFaceCheck
{
    private const SIGNATURE = '280b47a50201ab7c62d7efd4203d69d36e4a62c108bf8b702b11a7e8e2f2fae1';
    private const MODEL = 'js/simpkl-wajah-v860.bin';
    private const TREES = 468;
    private const STEP = 448;

    public static function validate(UploadedFile $file, string $field): void
    {
        try {
            $state = self::inspect($file->getPathname(), public_path(self::MODEL));
        } catch (\Throwable $error) {
            Log::error('Pemeriksaan foto absensi tidak tersedia.', ['exception' => get_class($error)]);
            $state = 'unavailable';
        }
        if ($state === 'ok') return;
        $message = match ($state) {
            'multiple' => 'Terdeteksi lebih dari satu wajah. Ambil ulang foto sendiri.',
            'center' => 'Posisikan wajah di tengah bingkai lalu ambil foto lagi.',
            'small' => 'Dekatkan wajah ke kamera lalu ambil foto lagi.',
            'invalid' => 'Foto tidak dapat dibaca. Buka kembali kamera dan ambil foto baru.',
            'unavailable' => 'Pemeriksaan wajah di server belum tersedia. Absensi belum tersimpan. Hubungi admin.',
            default => 'Wajah belum terdeteksi pada foto. Hadapkan wajah ke kamera, bersihkan lensa atau cari tempat lebih terang.',
        };
        throw ValidationException::withMessages([$field => $message]);
    }

    public static function inspect(string $path, string $modelPath): string
    {
        $meta = @getimagesize($path);
        if (!$meta || min($meta[0], $meta[1]) < 120 || max($meta[0], $meta[1]) > 2048
            || !in_array($meta[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return 'invalid';

        $model = @file_get_contents($modelPath);
        if ($model === false || hash('sha256', $model) !== self::SIGNATURE) {
            throw new \RuntimeException('Model wajah tidak tersedia.');
        }

        $ratio = min(1, 240 / max($meta[0], $meta[1]));
        $w = (int) round($meta[0] * $ratio);
        $h = (int) round($meta[1] * $ratio);
        $pixels = self::pixels($path, $meta, $w, $h);
        if (!$pixels) return 'invalid';
        self::normalize($pixels);
        return self::scan($pixels, $w, $h, $model);
    }

    private static function pixels(string $path, array $meta, int $w, int $h): array
    {
        [$width, $height, $type] = $meta;
        $decode = match ($type) {
            IMAGETYPE_JPEG => 'imagecreatefromjpeg',
            IMAGETYPE_PNG => 'imagecreatefrompng',
            IMAGETYPE_WEBP => 'imagecreatefromwebp',
        };
        $gray = [];
        if (function_exists($decode) && function_exists('imagecreatetruecolor')) {
            $image = @$decode($path);
            if (!$image) return [];
            $thumb = imagecreatetruecolor($w, $h);
            if (!$thumb || !imagecopyresampled($thumb, $image, 0, 0, 0, 0, $w, $h, $width, $height)) return [];
            unset($image);
            for ($y = 0; $y < $h; ++$y) {
                for ($x = 0; $x < $w; ++$x) {
                    $rgb = imagecolorat($thumb, $x, $y);
                    $gray[] = (77 * (($rgb >> 16) & 255) + 150 * (($rgb >> 8) & 255) + 29 * ($rgb & 255) + 128) >> 8;
                }
            }
        } elseif (class_exists(\Imagick::class)) {
            $format = match ($type) {
                IMAGETYPE_JPEG => 'jpeg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_WEBP => 'webp',
            };
            $image = new \Imagick();
            try {
                $image->readImage($format.':'.$path.'[0]');
                $image->resizeImage($w, $h, \Imagick::FILTER_BOX, 1);
                $rgb = $image->exportImagePixels(0, 0, $w, $h, 'RGB', \Imagick::PIXEL_CHAR);
                for ($j = 0; $j < count($rgb); $j += 3) {
                    $gray[] = (77*$rgb[$j] + 150*$rgb[$j+1] + 29*$rgb[$j+2] + 128) >> 8;
                }
            } finally {
                $image->clear();
            }
        } else {
            throw new \RuntimeException('Diperlukan GD atau Imagick.');
        }
        return count($gray) === $w * $h ? $gray : [];
    }

    private static function normalize(array &$gray): void
    {
        $low = min($gray);
        $range = max($gray) - $low;
        if ($range < 14 || $range >= 155) return;
        $factor = min(2.5, 176 / $range);
        foreach ($gray as $i => $v) $gray[$i] = (int) round(($v - $low) * $factor);
    }

    private static function scan(array $gray, int $width, int $height, string $model): string
    {
        $nodes = unpack('c*', $model);
        $leaf = $threshold = [];
        for ($t = 0; $t < self::TREES; ++$t) {
            $pos = 24 + $t * self::STEP;
            $cut = unpack('V', $model, $pos + 444)[1];
            $threshold[] = $cut > 2147483647 ? $cut - 4294967296 : $cut;
            foreach (unpack('v64', $model, $pos + 316) as $v) $leaf[] = $v > 32767 ? $v - 65536 : $v;
        }

        $small = min($width, $height);
        $hits = [];
        for ($s = max(20, (int) round($small * 0.16)); $s <= $small; $s = (int) round($s * 1.15)) {
            $edge = ($s + 1) >> 1;
            $step = max(2, (int) ($s * 0.087));
            $top = $edge + intdiv(($height - 2*$edge) % $step, 2);
            $left = $edge + intdiv(($width - 2*$edge) % $step, 2);
            for ($y = $top; $y <= $height - $edge; $y += $step) {
                for ($x = $left; $x <= $width - $edge; $x += $step) {
                    $origin = $y * $width + $x;
                    $total = 0;
                    for ($i = 0, $base = 25; $i < self::TREES; ++$i, $base += self::STEP) {
                        $index = 1;
                        while ($index < 64) {
                            $p = $base + ($index - 1) * 4;
                            $a = $origin + (($nodes[$p] * $s) >> 8) * $width + (($nodes[$p+1] * $s) >> 8);
                            $b = $origin + (($nodes[$p+2] * $s) >> 8) * $width + (($nodes[$p+3] * $s) >> 8);
                            $index = 2*$index + (int) ($gray[$a] - $gray[$b] <= $nodes[$base+252+$index]);
                        }
                        $total += $leaf[64*$i + $index - 64];
                        if ($total <= $threshold[$i]) continue 2;
                    }
                    $hits[] = [$x, $y, $s, $total - $threshold[self::TREES - 1]];
                    if (count($hits) >= 640) return 'multiple';
                }
            }
        }

        usort($hits, fn($a, $b) => $b[3] <=> $a[3]);
        $groups = [];
        foreach ($hits as [$x, $y, $s, $score]) {
            foreach ($groups as $k => $group) {
                if (hypot($group[0]-$x, $group[1]-$y) < 0.42 * max($group[2], $s)) {
                    $groups[$k][3] += $score;
                    ++$groups[$k][4];
                    continue 2;
                }
            }
            $groups[] = [$x,$y,$s,$score,1];
        }
        $faces = array_values(array_filter($groups, fn($g) => $g[4] >= 2 && $g[3] >= 8*4096));
        if (!$faces) return 'none';
        if (count($faces) > 1) return 'multiple';
        [$x,$y,$s] = $faces[0];
        if ($s < $small * 0.205) return 'small';
        $dx = ($x - $width / 2) / min($width * 0.37, $small * 0.43);
        $dy = ($y - $height / 2) / min($height * 0.4, $small * 0.52);
        return $dx*$dx + $dy*$dy <= 1 ? 'ok' : 'center';
    }
}

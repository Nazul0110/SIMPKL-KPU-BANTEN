<?php

namespace App\Services;

use App\Models\PengaturanGeolokasi;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GeolokasiService
{
    /** Jarak permukaan bumi dalam meter. */
    public static function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371008.8;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $r * 2 * atan2(sqrt(max(0, $a)), sqrt(max(0, 1 - $a)));
    }

    /** Validasi dilakukan di server untuk setiap permintaan absen masuk/pulang. */
    public function verify(Request $request): array
    {
        $data = $request->validate([
            'geo_latitude' => ['required', 'numeric', 'between:-90,90'],
            'geo_longitude' => ['required', 'numeric', 'between:-180,180'],
            'geo_accuracy' => ['required', 'numeric', 'min:0', 'max:10000'],
        ], [
            'geo_latitude.required' => 'Aktifkan izin lokasi sebelum melakukan absensi.',
            'geo_longitude.required' => 'Aktifkan izin lokasi sebelum melakukan absensi.',
            'geo_accuracy.required' => 'Akurasi GPS tidak tersedia. Periksa pengaturan lokasi perangkat.',
        ]);
        $office = PengaturanGeolokasi::query()->find(1);
        if (!$office) {
            throw ValidationException::withMessages([
                'lokasi' => 'Lokasi absensi belum diatur admin.',
            ]);
        }
        $distance = self::distanceMeters(
            (float) $office->latitude, (float) $office->longitude,
            (float) $data['geo_latitude'], (float) $data['geo_longitude']
        );
        $accuracy = (float) $data['geo_accuracy'];
        $radius = (int) $office->radius_meter;
        /* Tolak lokasi dengan ketidakpastian tinggi; saat dekat batas, seluruh lingkar */
        /* akurasi harus berada dalam radius. Ini mengurangi false positive lokasi di luar. */
        $maxAccuracy = max(25.0, min(100.0, $radius / 2));
        if ($accuracy > $maxAccuracy) {
            throw ValidationException::withMessages([
                'lokasi' => 'Akurasi GPS belum cukup. Aktifkan lokasi presisi dan coba lagi di tempat terbuka.',
            ]);
        }
        if ($distance + $accuracy > $radius) {
            throw ValidationException::withMessages([
                'lokasi' => 'Di luar radius absensi yang ditetapkan admin.',
            ]);
        }
        return [
            'latitude' => (float) $data['geo_latitude'],
            'longitude' => (float) $data['geo_longitude'],
            'akurasi_meter' => (int) ceil($accuracy),
            'jarak_meter' => (int) round($distance),
            'radius_meter' => $radius,
        ];
    }
}

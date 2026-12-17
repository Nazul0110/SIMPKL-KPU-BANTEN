<?php

namespace App\Http\Controllers;

use App\Models\PengaturanGeolokasi;
use Illuminate\Http\Request;
use App\Services\GoogleMapsPoint;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;

class AdminGeolokasiController extends Controller
{
    public function index()
    {
        $lokasi = PengaturanGeolokasi::query()->find(1);
        return view('admin.geolokasi', compact('lokasi'));
    }

    public function update(Request $request)
    {
        if ($request->input('action') === 'resolve_maps') {
            $key = 'geo-maps:'.$request->user()->id;
            if (RateLimiter::tooManyAttempts($key, 12)) {
                return response()->json(['message' => 'Terlalu banyak percobaan. Coba kembali sebentar lagi.'], 429);
            }
            RateLimiter::hit($key, 60);
            $input = $request->validate(['maps_url' => ['required', 'string', 'max:4096']]);
            try {
                return response()->json((new GoogleMapsPoint())->resolve($input['maps_url']));
            } catch (InvalidArgumentException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        }
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'between:50,50000'],
        ], [
            'latitude.required' => 'Pilih titik pada peta atau isi latitude.',
            'longitude.required' => 'Pilih titik pada peta atau isi longitude.',
            'radius_meter.between' => 'Radius harus antara 50 dan 50.000 meter.',
        ]);
        DB::transaction(function () use ($data, $request) {
            
            $lokasi = PengaturanGeolokasi::query()->whereKey(1)->lockForUpdate()->first();
            if (!$lokasi) {
                $lokasi = new PengaturanGeolokasi();
                $lokasi->id = 1;
            }
            $lokasi->fill([
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'radius_meter' => $data['radius_meter'],
                'updated_by' => $request->user()->id,
            ]);
            $lokasi->save();
        });
        return back()->with('success', 'Geo Lokasi berhasil disimpan.');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanGeolokasi extends Model
{
    protected $table = 'pengaturan_geolokasi';
    protected $fillable = ['latitude', 'longitude', 'radius_meter', 'updated_by'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meter' => 'integer',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class LocationOoh extends Model
{
    use HasFactory;

    // Tabel di migration bernama 'lokasioohs', bukan 'location_oohs' (default Laravel)
    protected $table = 'lokasioohs';

    protected $guarded = ['id'];

    protected $casts = [
        'is_priority' => 'boolean',
        'priority_order' => 'integer',
    ];

    // Remove casts because it breaks old string data
    // protected $casts = [
    //     'nama' => 'array',
    //     'deskripsi_lokasi' => 'array',
    // ];

    public function getNamaAttribute($value)
    {
        if (empty($value)) {
            return null;
        }
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    public function setNamaAttribute($value)
    {
        $this->attributes['nama'] = is_array($value) ? json_encode($value) : $value;
    }

    public function getDeskripsiLokasiAttribute($value)
    {
        if (empty($value)) {
            return null;
        }
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    public function setDeskripsiLokasiAttribute($value)
    {
        $this->attributes['deskripsi_lokasi'] = is_array($value) ? json_encode($value) : $value;
    }

    protected static function booted()
    {
        static::saved(function () {
            Cache::forget('homepage_data');
            Cache::forget('sumatra_map_data_v3_id');
            Cache::forget('sumatra_map_data_v3_en');
        });
        static::deleted(function () {
            Cache::forget('homepage_data');
            Cache::forget('sumatra_map_data_v3_id');
            Cache::forget('sumatra_map_data_v3_en');
        });
    }
}

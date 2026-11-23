<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PortofolioCategory extends Model
{
    use HasFactory;

    // Opsional: Definisikan nama tabel jika tidak mengikuti konvensi Laravel (jamak)
    // protected $table = 'portofolio_categories';

    protected $fillable = [
        'nama_kategori',
        'endpoint',
        'image',
    ];

    /**
     * Relasi One-to-Many ke model Portofolio.
     * * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function portofolios()
    {
        // Parameter 2: 'kategori' adalah foreign key di tabel portofolios
        // Parameter 3: 'id' adalah primary key di tabel portofolio_categories
        return $this->hasMany(Portofolio::class, 'kategori', 'id');
    }

    public static function generateUniqueEndpoint(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        if ($baseSlug === '') {
            $baseSlug = 'kategori';
        }

        $slug = $baseSlug;
        $count = 1;

        while (static::where('endpoint', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$baseSlug}-{$count}";
            $count++;
        }

        return $slug;
    }

    protected static function booted()
    {
        static::saving(function ($category) {
            if (empty($category->endpoint)) {
                $namaData = $category->nama_kategori;

                if (is_array($namaData)) {
                    $namaString = $namaData['id'] ?? $namaData['en'] ?? reset($namaData);
                } elseif (is_string($namaData)) {
                    $decoded = json_decode($namaData, true);
                    $namaString = is_array($decoded)
                        ? ($decoded['id'] ?? $decoded['en'] ?? reset($decoded))
                        : $namaData;
                } else {
                    $namaString = '';
                }

                $category->endpoint = static::generateUniqueEndpoint(
                    (string) $namaString,
                    $category->id
                );
            }
        });

        static::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('homepage_data');
        });
        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('homepage_data');
        });
    }
}
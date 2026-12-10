<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Destination extends Model
{
    protected $fillable = [
         'slug',
        'name',
        'city',
        'province',
        'category',
        'description',
        'ticket_price',
        'rating',
        'reviews_count',
        'latitude',
        'longitude',
        'facilities',
        'cover_image',
        'is_active',
    ];
    
    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'rating' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(DestinationPhoto::class)->orderBy('sort_order');
    }

    public static function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($path) ? $disk->url($path) : null;
    }


}

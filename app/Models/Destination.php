<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

class Destination extends Model
{
    public const IMAGE_EXTENSIONS = ['webp', 'jpg', 'jpeg', 'png'];
    protected $fillable = [
         'slug',
        'name',
        'city',
        'province',
        'category',
        'description',
        'ticket_price',
        'daily_capacity',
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
            'daily_capacity' => 'integer',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(DestinationPhoto::class)->orderBy('sort_order');
    }

    public function ticketTypes(): HasMany
    {
        return $this->hasMany(DestinationTicketType::class)->orderBy('sort_order');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(DestinationAddon::class)->orderBy('sort_order');
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(DestinationAvailability::class);
    }

    public function bookings(): MorphMany
    {
        return $this->morphMany(Booking::class, 'bookable');
    }

    public static function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = Storage::disk('public');

        foreach (self::candidatePaths($path) as $candidate) {
        if ($disk->exists($candidate)) {
            return $disk->url($candidate);
        }
    }

    return null;

        
    }

     private static function candidatePaths(string $path): array
     {
        $info = pathinfo($path);
        $extension = strtolower($info['extension'] ?? '');
        $directory = (isset($info['dirname']) && $info['dirname'] !== '.')
            ? $info['dirname'].'/'
            : '';

        if (in_array($extension, self::IMAGE_EXTENSIONS, true)) {
            $base = $directory.$info['filename'];

            return array_values(array_unique([
                $path,
                ...array_map(fn ($ext) => "{$base}.{$ext}", self::IMAGE_EXTENSIONS),
            ]));
    }

        return array_map(fn ($ext) => "{$path}.{$ext}", self::IMAGE_EXTENSIONS);
    }

}

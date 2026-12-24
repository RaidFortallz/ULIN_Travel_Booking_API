<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DestinationAddon extends Model
{
    public const PER_BOOKING = 'per_booking';

    public const PER_PERSON = 'per_person';

    protected $fillable = [
        'destination_id',
        'name',
        'description',
        'price',
        'pricing',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }
}
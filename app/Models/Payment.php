<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'booking_id',
        'attempt',
        'midtrans_order_id',
        'amount',
        'status',
        'snap_token',
        'redirect_url',
        'payment_type',
        'transaction_id',
        'expires_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
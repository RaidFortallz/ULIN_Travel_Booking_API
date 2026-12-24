<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MidtransNotification extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'transaction_status',
        'signature_valid',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'payload' => 'array',
            'received_at' => 'datetime',
        ];
    }
}
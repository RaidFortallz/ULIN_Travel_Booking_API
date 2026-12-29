<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Booking extends Model
{
    public const PENDING = 'pending_payment';

    public const CONFIRMED = 'confirmed';

    public const COMPLETED = 'completed';

    public const EXPIRED = 'expired';

    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'code',
        'user_id',
        'bookable_type',
        'bookable_id',
        'status',
        'visit_date',
        'participants',
        'subtotal',
        'discount',
        'total',
        'currency',
        'contact_name',
        'contact_email',
        'contact_phone',
        'notes',
        'snapshot',
        'idempotency_key',
        'expires_at',
        'paid_at',
        'cancelled_at',
        'used_at',
        'needs_refund',
        'reminder_sent_at',
        'payment_reminder_sent_at'
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'participants' => 'integer',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'snapshot' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'used_at' => 'datetime',
            'needs_refund' => 'boolean',
            'reminder_sent_at' => 'datetime',
            'payment_reminder_sent_at' => 'datetime',
        ];
    }

    public static function generateCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = 'ULN-';

            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookable(): MorphTo
    {
        return $this->morphTo();
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function travelers(): HasMany
    {
        return $this->hasMany(BookingTraveler::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('attempt');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany('attempt');
    }
}
<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payment\MidtransClient;
use App\Services\Payment\PaymentService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingService
{
    public function __construct(
        private BookingPricing $pricing,
        private BookingQuota $quota,
        private BookingLifecycle $lifecycle,
        private PaymentService $payments,
        private MidtransClient $midtrans,
    ) {
    }

    private function findByKey(User $user, string $key): ?Booking
    {
        return Booking::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $key)
            ->first();
    }

    public function create(User $user, Destination $destination, array $data, string $key): Booking
    {
        $existing = $this->findByKey($user, $key);

        if ($existing) {
            return $existing;
        }

        $quote = $this->pricing->quote($destination, $data);
        $others = array_values((array) ($data['travelers'] ?? []));

        if (count($others) > $quote['participants'] - 1) {
            throw ValidationException::withMessages([
                'travelers' => ['You listed more travelers than tickets.'],
            ]);
        }

        try {
            [$booking, $payment] = DB::transaction(function () use ($user, $destination, $data, $key, $quote, $others) {
                $this->quota->hold($destination, $quote['visit_date'], $quote['participants']);

                $booking = Booking::query()->create([
                    'code' => Booking::generateCode(),
                    'user_id' => $user->id,
                    'bookable_type' => 'destination',
                    'bookable_id' => $destination->id,
                    'status' => Booking::PENDING,
                    'visit_date' => $quote['visit_date'],
                    'participants' => $quote['participants'],
                    'subtotal' => $quote['subtotal'],
                    'discount' => $quote['discount'],
                    'total' => $quote['total'],
                    'currency' => $quote['currency'],
                    'contact_name' => $data['contact_name'],
                    'contact_email' => $data['contact_email'],
                    'contact_phone' => $data['contact_phone'],
                    'notes' => $data['notes'] ?? null,
                    'snapshot' => [
                        'destination' => [
                            'slug' => $destination->slug,
                            'name' => $destination->name,
                            'city' => $destination->city,
                            'province' => $destination->province,
                            'category' => $destination->category,
                            'cover_image' => $destination->cover_image,
                        ],
                    ],
                    'idempotency_key' => $key,
                    'expires_at' => now()->addMinutes((int) config('booking.hold_minutes')),
                ]);

                foreach ($quote['items'] as $item) {
                    $booking->items()->create([
                        'kind' => $item['kind'],
                        'ref_id' => $item['ref_id'],
                        'code' => $item['code'],
                        'name' => Str::limit($item['name'], 100, ''),
                        'unit_price' => $item['unit_price'],
                        'quantity' => $item['quantity'],
                        'line_total' => $item['line_total'],
                    ]);
                }

                $booking->travelers()->create([
                    'full_name' => $data['contact_name'],
                    'type' => 'adult',
                    'is_lead' => true,
                ]);

                foreach ($others as $traveler) {
                    $booking->travelers()->create([
                        'full_name' => $traveler['full_name'],
                        'type' => $traveler['type'],
                        'is_lead' => false,
                    ]);
                }

                $payment = $this->payments->newAttempt($booking);

                return [$booking, $payment];
            });
        } catch (UniqueConstraintViolationException $e) {
            $existing = $this->findByKey($user, $key);

            if ($existing) {
                return $existing;
            }

            throw $e;
        }

        try {
            $this->payments->issueSnap($booking, $payment);
        } catch (Throwable $e) {
            report($e);

            $this->lifecycle->cancel($booking->id);

            abort(502, 'The payment service is unavailable. Please try again in a moment.');
        }

        return $booking->refresh();
    }

    public function beginPayment(Booking $booking): Payment
    {
        [$payment, $isNew] = DB::transaction(function () use ($booking) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Booking::PENDING || ! $locked->expires_at || $locked->expires_at->isPast()) {
                abort(409, 'This booking can no longer be paid.');
            }

            $reusable = $locked->payments()
                ->where('status', 'pending')
                ->whereNotNull('redirect_url')
                ->where('expires_at', '>', now())
                ->orderByDesc('attempt')
                ->first();

            if ($reusable) {
                return [$reusable, false];
            }

            if ($locked->expires_at->getTimestamp() - now()->getTimestamp() < 300) {
                abort(422, 'There is not enough time left to start a new payment.');
            }

            return [$this->payments->newAttempt($locked), true];
        });

        if ($isNew) {
            try {
                $this->payments->issueSnap($booking->refresh(), $payment);
            } catch (Throwable $e) {
                report($e);

                $payment->forceFill(['status' => 'failed'])->save();

                abort(502, 'The payment service is unavailable. Please try again in a moment.');
            }
        }

        return $payment->refresh();
    }

    public function cancelByUser(Booking $booking): Booking
    {
        $pending = $booking->payments()->where('status', 'pending')->get();

        foreach ($pending as $payment) {
            try {
                $this->midtrans->cancel($payment->midtrans_order_id);
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->payments->sync($booking, true);
        $booking->refresh();

        if (in_array($booking->status, [Booking::CONFIRMED, Booking::COMPLETED], true)) {
            abort(409, 'This booking is already paid and cannot be cancelled here.');
        }

        return $this->lifecycle->cancel($booking->id);
    }

    public function refresh(Booking $booking): Booking
    {
        if ($booking->status !== Booking::PENDING) {
            return $booking;
        }

        $overdue = $booking->expires_at && $booking->expires_at->isPast();

        $this->payments->sync($booking, $overdue);
        $booking->refresh();

        if ($booking->status === Booking::PENDING && $booking->expires_at && $booking->expires_at->isPast()) {
            $this->lifecycle->expire($booking->id);
            $booking->refresh();
        }

        return $booking;
    }

    public function refreshOverdue(User $user): void
    {
        Booking::query()
            ->where('user_id', $user->id)
            ->where('status', Booking::PENDING)
            ->where('expires_at', '<=', now())
            ->get()
            ->each(fn (Booking $booking) => $this->refresh($booking));
    }
}
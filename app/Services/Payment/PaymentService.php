<?php

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\Booking\BookingLifecycle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    public function __construct(
        private MidtransClient $midtrans,
        private BookingLifecycle $lifecycle,
    ) {
    }

    public function newAttempt(Booking $booking): Payment
    {
        $attempt = (int) $booking->payments()->max('attempt') + 1;

        return $booking->payments()->create([
            'attempt' => $attempt,
            'midtrans_order_id' => $booking->code.'-'.$attempt,
            'amount' => $booking->total,
            'status' => 'pending',
            'expires_at' => $booking->expires_at,
        ]);
    }

    public function issueSnap(Booking $booking, Payment $payment): Payment
    {
        $booking->loadMissing('items');

        $seconds = $booking->expires_at->getTimestamp() - now()->getTimestamp();
        $minutes = max(5, (int) ceil($seconds / 60));

        $name = $booking->snapshot['destination']['name'] ?? 'Ulin booking';
        $items = [];
        $sum = 0;

        foreach ($booking->items as $item) {
            $items[] = [
                'id' => ($item->kind === 'ticket' ? 'T' : 'A').$item->ref_id,
                'price' => $item->unit_price,
                'quantity' => $item->quantity,
                'name' => Str::limit($name.' - '.$item->name, 50, ''),
            ];

            $sum += $item->unit_price * $item->quantity;
        }

        $difference = $payment->amount - $sum;

        if ($difference !== 0) {
            $items[] = [
                'id' => 'ADJ',
                'price' => $difference,
                'quantity' => 1,
                'name' => $difference < 0 ? 'Discount' : 'Adjustment',
            ];
        }

        $data = $this->midtrans->createSnap([
            'transaction_details' => [
                'order_id' => $payment->midtrans_order_id,
                'gross_amount' => $payment->amount,
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => Str::limit($booking->contact_name, 50, ''),
                'email' => $booking->contact_email,
                'phone' => $booking->contact_phone,
            ],
            'expiry' => [
                'start_time' => now(config('booking.timezone'))->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => $minutes,
            ],
            'callbacks' => [
                'finish' => url('/api/payments/finish').'?booking='.$booking->code,
            ],
        ]);

        $payment->forceFill([
            'snap_token' => $data['token'],
            'redirect_url' => $data['redirect_url'],
        ])->save();

        return $payment;
    }

    public function apply(Payment $payment, array $data): void
    {
        $status = (string) ($data['transaction_status'] ?? '');
        $fraud = (string) ($data['fraud_status'] ?? 'accept');

        $outcome = match (true) {
            $status === 'settlement' => 'paid',
            $status === 'capture' && $fraud === 'accept' => 'paid',
            $status === 'capture' => 'pending',
            $status === 'pending' => 'pending',
            in_array($status, ['deny', 'failure'], true) => 'failed',
            $status === 'cancel' => 'cancelled',
            $status === 'expire' => 'expired',
            default => 'ignore',
        };

        if ($outcome === 'ignore') {
            return;
        }

        if ($outcome === 'paid') {
            $gross = (int) round((float) ($data['gross_amount'] ?? 0));

            if ($gross !== $payment->amount) {
                Log::warning('Midtrans amount mismatch', [
                    'order_id' => $payment->midtrans_order_id,
                    'expected' => $payment->amount,
                    'received' => $gross,
                ]);

                $payment->forceFill(['status' => 'mismatch'])->save();

                return;
            }
        }

        $isPaid = DB::transaction(function () use ($payment, $data, $outcome) {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                return true;
            }

            $updates = [
                'status' => $outcome,
                'payment_type' => $data['payment_type'] ?? $locked->payment_type,
                'transaction_id' => $data['transaction_id'] ?? $locked->transaction_id,
            ];

            if ($outcome === 'paid') {
                $updates['paid_at'] = now();
            }

            $locked->forceFill($updates)->save();

            return $outcome === 'paid';
        });

        if ($isPaid) {
            $this->lifecycle->confirm($payment->booking_id);
        }
    }

    public function sync(Booking $booking, bool $force = false): void
    {
        if ($booking->status !== Booking::PENDING) {
            return;
        }

        if (! $force && ! Cache::add('booking-sync:'.$booking->id, 1, 8)) {
            return;
        }

        $payments = $booking->payments()
            ->where('status', 'pending')
            ->orderByDesc('attempt')
            ->limit(3)
            ->get();

        foreach ($payments as $payment) {
            try {
                $data = $this->midtrans->status($payment->midtrans_order_id);
            } catch (Throwable $e) {
                report($e);

                continue;
            }

            if ($data !== null) {
                $this->apply($payment, $data);
            }
        }
    }
}
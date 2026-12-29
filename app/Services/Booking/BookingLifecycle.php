<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Services\Notification\BookingNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingLifecycle
{
    public function __construct(
        private BookingQuota $quota,
        private BookingNotifier $notifier,
    ) {
    }

    public function confirm(int $bookingId, ?Carbon $paidAt = null): Booking
    {
        $newlyConfirmed = false;

        $booking = DB::transaction(function () use ($bookingId, $paidAt, &$newlyConfirmed) {
            $booking = Booking::query()->whereKey($bookingId)->lockForUpdate()->firstOrFail();

            if (in_array($booking->status, [Booking::CONFIRMED, Booking::COMPLETED], true)) {
                return $booking;
            }

            if ($booking->status === Booking::PENDING) {
                $booking->forceFill([
                    'status' => Booking::CONFIRMED,
                    'paid_at' => $paidAt ?? now(),
                    'expires_at' => null,
                ])->save();

                $newlyConfirmed = true;

                return $booking;
            }

            if ($this->quota->reclaim($booking)) {
                $booking->forceFill([
                    'status' => Booking::CONFIRMED,
                    'paid_at' => $paidAt ?? now(),
                    'cancelled_at' => null,
                    'expires_at' => null,
                ])->save();

                $newlyConfirmed = true;
            } else {
                $booking->forceFill([
                    'needs_refund' => true,
                    'paid_at' => $paidAt ?? now(),
                ])->save();
            }

            return $booking;
        });

        if ($newlyConfirmed) {
            $this->notifier->confirmed($booking);
        }

        return $booking;
    }

    public function expire(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId) {
            $booking = Booking::query()->whereKey($bookingId)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::PENDING) {
                return $booking;
            }

            $this->quota->release($booking);

            $booking->forceFill(['status' => Booking::EXPIRED])->save();
            $booking->payments()->where('status', 'pending')->update(['status' => 'expired']);

            return $booking;
        });
    }

    public function cancel(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId) {
            $booking = Booking::query()->whereKey($bookingId)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::PENDING) {
                return $booking;
            }

            $this->quota->release($booking);

            $booking->forceFill([
                'status' => Booking::CANCELLED,
                'cancelled_at' => now(),
            ])->save();
            $booking->payments()->where('status', 'pending')->update(['status' => 'cancelled']);

            return $booking;
        });
    }
}
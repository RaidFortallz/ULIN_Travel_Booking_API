<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\Booking\BookingService;
use App\Services\Payment\PaymentService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Expire unpaid bookings, release their held spots, and re-check pending payments';

    public function handle(BookingService $bookings, PaymentService $payments): int
    {
        $expired = 0;

        Booking::query()
            ->where('status', Booking::PENDING)
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(50, function ($chunk) use ($bookings, &$expired) {
                foreach ($chunk as $booking) {
                    if ($bookings->refresh($booking)->status === Booking::EXPIRED) {
                        $expired++;
                    }
                }
            });

        Booking::query()
            ->where('status', Booking::PENDING)
            ->where('expires_at', '>', now())
            ->where('created_at', '<=', now()->subMinutes(2))
            ->orderBy('id')
            ->chunkById(50, function ($chunk) use ($payments) {
                foreach ($chunk as $booking) {
                    $payments->sync($booking);
                }
            });

        $this->info("Expired {$expired} booking(s).");

        return self::SUCCESS;
    }
}
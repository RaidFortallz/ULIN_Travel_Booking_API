<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\Booking\BookingPricing;
use Illuminate\Console\Command;

class CompleteBookings extends Command
{
    protected $signature = 'bookings:complete';

    protected $description = 'Mark confirmed bookings as completed once the visit date has passed';

    public function handle(BookingPricing $pricing): int
    {
        $count = Booking::query()
            ->where('status', Booking::CONFIRMED)
            ->whereDate('visit_date', '<', $pricing->today()->toDateString())
            ->update(['status' => Booking::COMPLETED]);

        $this->info("Completed {$count} booking(s).");

        return self::SUCCESS;
    }
}
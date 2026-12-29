<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\Notification\BookingNotifier;
use Illuminate\Console\Command;

class SendBookingReminders extends Command
{
    protected $signature = 'bookings:remind {--force : Ignore the daytime window and the 3-hour rule}';

    protected $description = 'Send payment and visit reminder push notifications';

    public function handle(BookingNotifier $notifier): int
    {
        $force = (bool) $this->option('force');
        $payment = 0;
        $visit = 0;

        Booking::query()
            ->with('user')
            ->where('status', Booking::PENDING)
            ->whereNull('payment_reminder_sent_at')
            ->whereBetween('expires_at', [now(), now()->addMinutes(10)])
            ->orderBy('id')
            ->chunkById(50, function ($chunk) use ($notifier, &$payment) {
                foreach ($chunk as $booking) {
                    $booking->forceFill(['payment_reminder_sent_at' => now()])->save();
                    $notifier->paymentReminder($booking);
                    $payment++;
                }
            });

        $local = now(config('booking.timezone'));

        if ($force || ($local->hour >= 9 && $local->hour < 20)) {
            Booking::query()
                ->with('user')
                ->where('status', Booking::CONFIRMED)
                ->whereNull('reminder_sent_at')
                ->whereDate('visit_date', $local->copy()->addDay()->toDateString())
                ->when(! $force, fn ($query) => $query->where('paid_at', '<=', now()->subHours(3)))
                ->orderBy('id')
                ->chunkById(50, function ($chunk) use ($notifier, &$visit) {
                    foreach ($chunk as $booking) {
                        $booking->forceFill(['reminder_sent_at' => now()])->save();
                        $notifier->visitReminder($booking);
                        $visit++;
                    }
                });
        }

        $this->info("Payment reminders: {$payment}. Visit reminders: {$visit}.");

        return self::SUCCESS;
    }
}
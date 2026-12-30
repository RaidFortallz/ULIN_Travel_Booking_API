<?php

namespace App\Services\Notification;

use App\Models\Booking;
use App\Models\UserNotification;
use Throwable;

class BookingNotifier
{
    public function __construct(private FcmService $fcm)
    {
    }

    private function name(Booking $booking): string
    {
        return $booking->snapshot['destination']['name'] ?? 'your trip';
    }

    public function confirmed(Booking $booking): void
    {
        $date = $booking->visit_date->format('D, j M Y');

        $this->send(
            $booking,
            'Payment received',
            "Your booking for {$this->name($booking)} on {$date} is confirmed. Tap to open your voucher.",
            'booking_confirmed'
        );
    }

    public function visitReminder(Booking $booking): void
    {
        $this->send(
            $booking,
            'Your visit is tomorrow',
            "{$this->name($booking)} is tomorrow. Keep your voucher ready.",
            'visit_reminder'
        );
    }

    public function paymentReminder(Booking $booking): void
    {
        $this->send(
            $booking,
            'Complete your payment',
            "Your spots at {$this->name($booking)} are held for a few more minutes.",
            'payment_reminder'
        );
    }

    private function send(Booking $booking, string $title, string $body, string $type): void
    {
        try {
            $user = $booking->user;

            if (! $user) {
                return;
            }

            $notification = UserNotification::query()->create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => ['booking_code' => $booking->code],
            ]);

            $this->fcm->sendToUser($user, $title, $body, [
                'type' => $type,
                'booking_code' => $booking->code,
                'notification_id' => $notification->id,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
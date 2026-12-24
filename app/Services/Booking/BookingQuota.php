<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\DestinationAvailability;
use Illuminate\Validation\ValidationException;

class BookingQuota
{
    public function __construct(private BookingPricing $pricing)
    {
    }

    private function lockRow(int $destinationId, string $date): DestinationAvailability
    {
        DestinationAvailability::query()->insertOrIgnore([
            'destination_id' => $destinationId,
            'date' => $date,
            'booked' => 0,
            'is_closed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DestinationAvailability::query()
            ->where('destination_id', $destinationId)
            ->where('date', $date)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function hold(Destination $destination, string $date, int $participants): void
    {
        $row = $this->lockRow($destination->id, $date);
        $state = $this->pricing->state($destination, $row);

        if ($state['status'] === 'closed') {
            throw ValidationException::withMessages([
                'visit_date' => ['This destination is closed on the selected date.'],
            ]);
        }

        if ($state['remaining'] !== null && $state['remaining'] < $participants) {
            throw ValidationException::withMessages([
                'visit_date' => [
                    $state['remaining'] === 0
                        ? 'This date is sold out.'
                        : "Only {$state['remaining']} spots are left on this date.",
                ],
            ]);
        }

        $row->increment('booked', $participants);
    }

    public function release(Booking $booking): void
    {
        $row = $this->lockRow($booking->bookable_id, $booking->visit_date->toDateString());

        $row->forceFill([
            'booked' => max(0, $row->booked - $booking->participants),
        ])->save();
    }

    public function reclaim(Booking $booking): bool
    {
        $destination = Destination::query()->find($booking->bookable_id);

        if (! $destination) {
            return false;
        }

        $row = $this->lockRow($destination->id, $booking->visit_date->toDateString());
        $state = $this->pricing->state($destination, $row);

        if ($state['status'] === 'closed') {
            return false;
        }

        if ($state['remaining'] !== null && $state['remaining'] < $booking->participants) {
            return false;
        }

        $row->increment('booked', $booking->participants);

        return true;
    }
}
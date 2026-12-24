<?php

namespace App\Services\Booking;

use App\Models\Destination;
use App\Models\DestinationAddon;
use App\Models\DestinationAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class BookingPricing
{
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('booking.timezone'))->startOfDay();
    }

    public function lastDate(): CarbonImmutable
    {
        return $this->today()->addDays((int) config('booking.window_days'));
    }

    public function state(Destination $destination, ?DestinationAvailability $row): array
    {
        $capacity = $row?->capacity ?? $destination->daily_capacity;
        $booked = $row?->booked ?? 0;
        $closed = (bool) ($row?->is_closed ?? false);
        $remaining = $capacity === null ? null : max(0, $capacity - $booked);

        $status = 'available';

        if ($closed) {
            $status = 'closed';
        } elseif ($remaining !== null && $remaining === 0) {
            $status = 'sold_out';
        }

        return [
            'status' => $status,
            'capacity' => $capacity,
            'booked' => $booked,
            'remaining' => $remaining,
        ];
    }

    public function calendar(Destination $destination): array
    {
        $today = $this->today();
        $last = $this->lastDate();

        $rows = DestinationAvailability::query()
            ->where('destination_id', $destination->id)
            ->whereBetween('date', [$today->toDateString(), $last->toDateString()])
            ->get()
            ->keyBy(fn (DestinationAvailability $row) => $row->date->toDateString());

        $days = [];

        for ($day = $today; $day->lte($last); $day = $day->addDay()) {
            $key = $day->toDateString();
            $state = $this->state($destination, $rows->get($key));

            $days[] = [
                'date' => $key,
                'status' => $state['status'],
                'remaining' => $state['remaining'],
            ];
        }

        return $days;
    }

    public function quote(Destination $destination, array $selection): array
    {
        $timezone = config('booking.timezone');
        $date = CarbonImmutable::createFromFormat('!Y-m-d', (string) ($selection['visit_date'] ?? ''), $timezone);

        if ($date === false) {
            $this->fail('visit_date', 'Please choose a valid date.');
        }

        if ($date->lt($this->today()) || $date->gt($this->lastDate())) {
            $this->fail(
                'visit_date',
                'Please choose a date within the next '.config('booking.window_days').' days.'
            );
        }

        $types = $destination->ticketTypes()
            ->where('is_active', true)
            ->get()
            ->keyBy('code');

        if ($types->isEmpty()) {
            $this->fail('destination', 'This destination is not available for booking yet.');
        }

        $items = [];
        $subtotal = 0;
        $participants = 0;
        $adults = 0;

        foreach ((array) ($selection['tickets'] ?? []) as $code => $quantity) {
            $quantity = (int) $quantity;

            if ($quantity <= 0) {
                continue;
            }

            $type = $types->get((string) $code);

            if (! $type) {
                $this->fail("tickets.{$code}", 'This ticket type is not available.');
            }

            $lineTotal = $type->price * $quantity;

            $items[] = [
                'kind' => 'ticket',
                'ref_id' => $type->id,
                'code' => $type->code,
                'name' => $type->name,
                'unit_price' => $type->price,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ];

            $subtotal += $lineTotal;
            $participants += $quantity;

            if ($type->code === 'adult') {
                $adults += $quantity;
            }
        }

        $maxParticipants = (int) config('booking.max_participants');
        $minAdults = (int) config('booking.min_adults');

        if ($participants < 1) {
            $this->fail('tickets', 'Please add at least one ticket.');
        }

        if ($participants > $maxParticipants) {
            $this->fail('tickets', "You can book up to {$maxParticipants} people at a time.");
        }

        if ($adults < $minAdults) {
            $this->fail('tickets.adult', 'At least one adult ticket is required.');
        }

        $addonIds = array_values(array_unique(array_map('intval', (array) ($selection['addons'] ?? []))));

        if ($addonIds !== []) {
            $addons = $destination->addons()
                ->where('is_active', true)
                ->whereIn('id', $addonIds)
                ->get();

            if ($addons->count() !== count($addonIds)) {
                $this->fail('addons', 'One or more add-ons are not available.');
            }

            foreach ($addons as $addon) {
                $quantity = $addon->pricing === DestinationAddon::PER_PERSON ? $participants : 1;
                $lineTotal = $addon->price * $quantity;

                $items[] = [
                    'kind' => 'addon',
                    'ref_id' => $addon->id,
                    'code' => null,
                    'name' => $addon->name,
                    'unit_price' => $addon->price,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ];

                $subtotal += $lineTotal;
            }
        }

        $row = DestinationAvailability::query()
            ->where('destination_id', $destination->id)
            ->where('date', $date->toDateString())
            ->first();

        $state = $this->state($destination, $row);

        if ($state['status'] === 'closed') {
            $this->fail('visit_date', 'This destination is closed on the selected date.');
        }

        if ($state['remaining'] !== null && $state['remaining'] < $participants) {
            $this->fail(
                'visit_date',
                $state['remaining'] === 0
                    ? 'This date is sold out.'
                    : "Only {$state['remaining']} spots are left on this date."
            );
        }

        return [
            'destination' => $destination->slug,
            'visit_date' => $date->toDateString(),
            'currency' => config('booking.currency'),
            'participants' => $participants,
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => 0,
            'total' => $subtotal,
            'remaining' => $state['remaining'],
        ];
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
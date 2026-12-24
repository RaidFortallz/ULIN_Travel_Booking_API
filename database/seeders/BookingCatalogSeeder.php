<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\DestinationAddon;
use App\Models\DestinationTicketType;
use Illuminate\Database\Seeder;

class BookingCatalogSeeder extends Seeder
{
    public function run(): void
    {
        Destination::query()->each(function (Destination $destination) {
            if ($destination->daily_capacity === null) {
                $destination->forceFill([
                    'daily_capacity' => (int) config('booking.default_daily_capacity'),
                ])->save();
            }

            $price = (int) $destination->ticket_price;

            if ($price <= 0) {
                return;
            }

            DestinationTicketType::firstOrCreate(
                ['destination_id' => $destination->id, 'code' => 'adult'],
                ['name' => 'Adult', 'price' => $price, 'sort_order' => 1]
            );

            DestinationTicketType::firstOrCreate(
                ['destination_id' => $destination->id, 'code' => 'child'],
                ['name' => 'Child', 'price' => (int) round($price * 0.5), 'sort_order' => 2]
            );

            $facilities = collect($destination->facilities ?? [])
                ->map(fn ($facility) => strtolower((string) $facility));

            if ($facilities->contains(fn ($facility) => str_contains($facility, 'guide'))) {
                DestinationAddon::firstOrCreate(
                    ['destination_id' => $destination->id, 'name' => 'Local guide'],
                    [
                        'description' => 'A local guide for your group',
                        'price' => 150000,
                        'pricing' => DestinationAddon::PER_BOOKING,
                        'sort_order' => 1,
                    ]
                );
            }

            if ($facilities->contains(fn ($facility) => str_contains($facility, 'parking'))) {
                DestinationAddon::firstOrCreate(
                    ['destination_id' => $destination->id, 'name' => 'Parking'],
                    [
                        'description' => 'Parking for one vehicle',
                        'price' => 10000,
                        'pricing' => DestinationAddon::PER_BOOKING,
                        'sort_order' => 2,
                    ]
                );
            }
        });
    }
}
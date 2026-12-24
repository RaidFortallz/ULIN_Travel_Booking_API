<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DestinationResource;
use App\Models\Destination;
use App\Services\Booking\BookingPricing;
use Illuminate\Http\JsonResponse;

class BookingOptionsController extends Controller
{
    public function show(string $slug, BookingPricing $pricing): JsonResponse
    {
        $destination = Destination::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->firstOrFail();

        $types = $destination->ticketTypes()->where('is_active', true)->get();
        $addons = $destination->addons()->where('is_active', true)->get();

        return response()->json([
            'data' => [
                'destination' => new DestinationResource($destination),
                'bookable' => $types->isNotEmpty(),
                'currency' => config('booking.currency'),
                'rules' => [
                    'min_date' => $pricing->today()->toDateString(),
                    'max_date' => $pricing->lastDate()->toDateString(),
                    'max_participants' => (int) config('booking.max_participants'),
                    'min_adults' => (int) config('booking.min_adults'),
                ],
                'ticket_types' => $types->map(fn ($type) => [
                    'id' => $type->id,
                    'code' => $type->code,
                    'name' => $type->name,
                    'price' => $type->price,
                ])->values(),
                'addons' => $addons->map(fn ($addon) => [
                    'id' => $addon->id,
                    'name' => $addon->name,
                    'description' => $addon->description,
                    'price' => $addon->price,
                    'pricing' => $addon->pricing,
                ])->values(),
                'availability' => $types->isNotEmpty() ? $pricing->calendar($destination) : [],
            ],
        ]);
    }
}
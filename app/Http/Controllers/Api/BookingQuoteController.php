<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuoteBookingRequest;
use App\Models\Destination;
use App\Services\Booking\BookingPricing;
use Illuminate\Http\JsonResponse;

class BookingQuoteController extends Controller
{
    public function store(QuoteBookingRequest $request, BookingPricing $pricing): JsonResponse
    {
        $data = $request->validated();

        $destination = Destination::query()
            ->where('is_active', true)
            ->where('slug', $data['destination'])
            ->firstOrFail();

        return response()->json([
            'data' => $pricing->quote($destination, $data),
        ]);
    }
}
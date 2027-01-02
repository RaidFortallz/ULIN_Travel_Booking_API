<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        return response()->json([
            'data' => [
                'destinations' => Destination::query()->where('is_active', true)->count(),
                'archived' => Destination::query()->where('is_active', false)->count(),
                'users' => User::query()->where('role', 'user')->count(),
                'bookings' => Booking::query()
                    ->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED])
                    ->count(),
            ],
        ]);
    }
}
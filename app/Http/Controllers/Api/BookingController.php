<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateBookingRequest;
use App\Http\Resources\BookingDetailResource;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Destination;
use App\Services\Booking\BookingPricing;
use App\Services\Booking\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    private function owned(Request $request, string $code): Booking
    {
        return Booking::query()
            ->where('user_id', $request->user()->id)
            ->where('code', strtoupper($code))
            ->firstOrFail();
    }

    private function detail(Booking $booking, int $status = 200): JsonResponse
    {
        $booking->load(['items', 'travelers', 'payments']);

        return response()->json(['data' => new BookingDetailResource($booking)], $status);
    }

    public function index(Request $request, BookingPricing $pricing): AnonymousResourceCollection
    {
        $request->validate([
            'tab' => ['nullable', 'in:upcoming,waiting,history'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $this->bookings->refreshOverdue($request->user());

        $tab = $request->query('tab', 'upcoming');
        $today = $pricing->today()->toDateString();

        $query = Booking::query()->where('user_id', $request->user()->id);

        if ($tab === 'upcoming') {
            $query->where('status', Booking::CONFIRMED)
                ->whereDate('visit_date', '>=', $today)
                ->orderBy('visit_date')
                ->orderBy('id');
        } elseif ($tab === 'waiting') {
            $query->where('status', Booking::PENDING)
                ->where('expires_at', '>', now())
                ->orderBy('expires_at');
        } else {
            $query->where(function ($q) use ($today) {
                $q->whereIn('status', [Booking::COMPLETED, Booking::EXPIRED, Booking::CANCELLED])
                    ->orWhere(function ($q2) use ($today) {
                        $q2->where('status', Booking::CONFIRMED)->whereDate('visit_date', '<', $today);
                    });
            })->orderByDesc('visit_date')->orderByDesc('id');
        }

        return BookingResource::collection(
            $query->paginate((int) $request->query('per_page', 20))
        );
    }

    public function store(CreateBookingRequest $request): JsonResponse
    {
        $data = $request->validated();

        $destination = Destination::query()
            ->where('is_active', true)
            ->where('slug', $data['destination'])
            ->firstOrFail();

        $booking = $this->bookings->create(
            $request->user(),
            $destination,
            $data,
            $data['idempotency_key'],
        );

        return $this->detail($booking, 201);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $booking = $this->bookings->refresh($this->owned($request, $code));

        return $this->detail($booking);
    }

    public function pay(Request $request, string $code): JsonResponse
    {
        $booking = $this->bookings->refresh($this->owned($request, $code));

        $this->bookings->beginPayment($booking);

        return $this->detail($booking->refresh());
    }

    public function cancel(Request $request, string $code): JsonResponse
    {
        $booking = $this->bookings->refresh($this->owned($request, $code));

        if ($booking->status === Booking::PENDING) {
            $booking = $this->bookings->cancelByUser($booking);
        } elseif (in_array($booking->status, [Booking::CONFIRMED, Booking::COMPLETED], true)) {
            abort(409, 'This booking is already paid and cannot be cancelled here.');
        }

        return $this->detail($booking);
    }
}
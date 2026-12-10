<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DestinationDetailResource;
use App\Http\Resources\DestinationResource;
use App\Models\Destination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    public function index(Request $request): JsonResponse
        {
            $data = $request->validate([
            'sort' => ['nullable', 'in:rating,name'],
            'category' => ['nullable', 'string', 'max:30'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Destination::query()->where('is_active', true);

        if (! empty($data['category'])) {
            $query->where('category', $data['category']);
        }

        if (($data['sort'] ?? 'rating') === 'name') {
            $query->orderBy('name');
        } else {
            $query->orderByDesc('rating')->orderByDesc('reviews_count');
        }

        $destinations = $query->limit($data['limit'] ?? 10)->get();

        return response()->json([
            'data' => DestinationResource::collection($destinations),
        ]);
        }

        public function show(string $slug): JsonResponse
    {
        $destination = Destination::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->with('photos')
            ->firstOrFail();

        return response()->json([
            'data' => new DestinationDetailResource($destination),
        ]);
    }
}

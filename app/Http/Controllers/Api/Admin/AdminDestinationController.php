<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\DestinationDetailResource;
use App\Models\Destination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AdminDestinationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $mimes = implode(',', Destination::IMAGE_EXTENSIONS);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', 'in:mountain,temple,beach,lake,nature,culture,city'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'ticket_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'rating' => ['nullable', 'numeric', 'between:0,5'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'facilities' => ['nullable', 'array', 'max:12'],
            'facilities.*' => ['string', 'max:40'],
            'cover' => ['required', 'file', 'mimes:'.$mimes, 'max:4096'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['file', 'mimes:'.$mimes, 'max:4096'],
        ]);

        $slug = $this->uniqueSlug($data['name']);
        $directory = "destinations/{$slug}";

        try {
            $cover = $request->file('cover');
            $coverPath = $cover->storeAs(
                $directory,
                'cover.'.strtolower($cover->extension()),
                'public'
            );

            $photoPaths = [];

            foreach ($request->file('photos', []) as $index => $photo) {
                $photoPaths[] = $photo->storeAs(
                    $directory,
                    'photo-'.($index + 1).'.'.strtolower($photo->extension()),
                    'public'
                );
            }

            $destination = DB::transaction(function () use ($data, $slug, $coverPath, $photoPaths) {
                $destination = Destination::create([
                    'slug' => $slug,
                    'name' => $data['name'],
                    'city' => $data['city'],
                    'province' => $data['province'],
                    'category' => $data['category'],
                    'description' => $data['description'],
                    'ticket_price' => $data['ticket_price'] ?? null,
                    'rating' => $data['rating'] ?? 0,
                    'reviews_count' => 0,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'facilities' => array_values($data['facilities'] ?? []),
                    'cover_image' => $coverPath,
                    'is_active' => true,
                ]);

                foreach ($photoPaths as $order => $path) {
                    $destination->photos()->create([
                        'path' => $path,
                        'sort_order' => $order + 1,
                    ]);
                }

                return $destination;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->deleteDirectory($directory);

            throw $e;
        }

        return response()->json([
            'message' => 'Destination created.',
            'data' => new DestinationDetailResource($destination->load('photos')),
        ], 201);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'destination';
        $slug = $base;
        $counter = 2;

        while (Destination::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
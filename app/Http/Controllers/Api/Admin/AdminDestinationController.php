<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminDestinationDetailResource;
use App\Http\Resources\AdminDestinationResource;
use App\Models\Destination;
use App\Models\DestinationPhoto;
use App\Models\DestinationTicketType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminDestinationController extends Controller
{
    private const CATEGORIES = 'mountain,temple,beach,lake,nature,culture,city';

    private const MAX_PHOTOS = 10;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', 'in:active,archived,all'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Destination::query()->withCount('bookings');
        $status = $request->query('status', 'all');

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'archived') {
            $query->where('is_active', false);
        }

        $term = trim((string) $request->query('q', ''));

        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';

            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('province', 'like', $like);
            });
        }

        $paginator = $query
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate((int) $request->query('per_page', 50));

        return AdminDestinationResource::collection($paginator)->additional([
            'counts' => [
                'active' => Destination::query()->where('is_active', true)->count(),
                'archived' => Destination::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $destination = Destination::query()
            ->where('slug', $slug)
            ->withCount('bookings')
            ->with('photos')
            ->firstOrFail();

        return response()->json(['data' => new AdminDestinationDetailResource($destination)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(true));

        $slug = $this->uniqueSlug($data['name']);
        $directory = "destinations/{$slug}";
        $disk = Storage::disk('public');
        $stored = [];

        try {
            $destination = DB::transaction(function () use ($request, $data, $slug, $directory, &$stored) {
                $cover = $request->file('cover');
                $coverPath = $cover->storeAs(
                    $directory,
                    'cover.'.strtolower($cover->extension()),
                    'public'
                );
                $stored[] = $coverPath;

                $destination = Destination::query()->create([
                    ...$this->attributes($data),
                    'slug' => $slug,
                    'reviews_count' => 0,
                    'cover_image' => $coverPath,
                    'is_active' => true,
                ]);

                foreach ($request->file('photos', []) as $index => $photo) {
                    $path = $photo->storeAs(
                        $directory,
                        'photo-'.($index + 1).'.'.strtolower($photo->extension()),
                        'public'
                    );
                    $stored[] = $path;

                    $destination->photos()->create([
                        'path' => $path,
                        'sort_order' => $index + 1,
                    ]);
                }

                $this->syncAdultTicket($destination);

                return $destination;
            });
        } catch (Throwable $e) {
            foreach ($stored as $path) {
                $disk->delete($path);
            }

            $disk->deleteDirectory($directory);

            throw $e;
        }

        $destination->loadCount('bookings')->load('photos');

        return response()->json([
            'message' => 'Destination created.',
            'data' => new AdminDestinationDetailResource($destination),
        ], 201);
    }

    public function update(Request $request, string $slug): JsonResponse
    {
        $destination = Destination::query()->where('slug', $slug)->firstOrFail();
        $data = $request->validate($this->rules(false));

        $disk = Storage::disk('public');
        $directory = "destinations/{$destination->slug}";
        $newPhotos = $request->file('photos', []);

        $requested = array_map('intval', $data['remove_photos'] ?? []);
        $currentIds = $destination->photos()->pluck('id')->all();
        $removing = array_values(array_intersect(array_unique($requested), $currentIds));

        if (count($currentIds) - count($removing) + count($newPhotos) > self::MAX_PHOTOS) {
            throw ValidationException::withMessages([
                'photos' => ['A destination can have up to '.self::MAX_PHOTOS.' gallery photos.'],
            ]);
        }

        $stored = [];
        $obsolete = [];

        try {
            DB::transaction(function () use (
                $request,
                $destination,
                $data,
                $directory,
                $removing,
                $newPhotos,
                &$stored,
                &$obsolete,
            ) {
                $attributes = $this->attributes($data);

                if ($request->hasFile('cover')) {
                    $cover = $request->file('cover');
                    $path = $cover->storeAs(
                        $directory,
                        'cover-'.Str::lower(Str::random(6)).'.'.strtolower($cover->extension()),
                        'public'
                    );

                    $stored[] = $path;

                    if ($destination->cover_image) {
                        $obsolete[] = $destination->cover_image;
                    }

                    $attributes['cover_image'] = $path;
                }

                $destination->update($attributes);

                if ($removing !== []) {
                    foreach ($destination->photos()->whereIn('id', $removing)->get() as $photo) {
                        $obsolete[] = $photo->path;
                        $photo->delete();
                    }
                }

                $order = (int) DestinationPhoto::query()
                    ->where('destination_id', $destination->id)
                    ->max('sort_order');

                foreach ($newPhotos as $photo) {
                    $order++;

                    $path = $photo->storeAs(
                        $directory,
                        'photo-'.Str::lower(Str::random(6)).'.'.strtolower($photo->extension()),
                        'public'
                    );

                    $stored[] = $path;

                    $destination->photos()->create([
                        'path' => $path,
                        'sort_order' => $order,
                    ]);
                }

                if ($destination->wasChanged('ticket_price')) {
                    $this->syncAdultTicket($destination);
                }
            });
        } catch (Throwable $e) {
            foreach ($stored as $path) {
                $disk->delete($path);
            }

            throw $e;
        }

        foreach (array_unique($obsolete) as $path) {
            if ($path && $disk->exists($path)) {
                $disk->delete($path);
            }
        }

        $destination->refresh()->loadCount('bookings')->load('photos');

        return response()->json([
            'message' => 'Destination updated.',
            'data' => new AdminDestinationDetailResource($destination),
        ]);
    }

    public function archive(string $slug): JsonResponse
    {
        return $this->setActive($slug, false, 'Destination archived.');
    }

    public function restore(string $slug): JsonResponse
    {
        return $this->setActive($slug, true, 'Destination restored.');
    }

    public function destroy(string $slug): JsonResponse
    {
        $destination = Destination::query()->where('slug', $slug)->firstOrFail();

        if ($destination->bookings()->exists()) {
            return response()->json([
                'message' => 'This destination has bookings and cannot be deleted. Archive it instead.',
                'code' => 'has_bookings',
            ], 409);
        }

        $paths = collect([$destination->cover_image])
            ->merge($destination->photos()->pluck('path'))
            ->filter()
            ->all();

        $directory = "destinations/{$destination->slug}";

        DB::transaction(fn () => $destination->delete());

        $disk = Storage::disk('public');

        foreach ($paths as $path) {
            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        }

        $disk->deleteDirectory($directory);

        return response()->json(['message' => 'Destination deleted.']);
    }

    private function setActive(string $slug, bool $active, string $message): JsonResponse
    {
        $destination = Destination::query()->where('slug', $slug)->firstOrFail();

        $destination->update(['is_active' => $active]);
        $destination->loadCount('bookings');

        return response()->json([
            'message' => $message,
            'data' => new AdminDestinationResource($destination),
        ]);
    }

    private function rules(bool $creating): array
    {
        $mimes = implode(',', Destination::IMAGE_EXTENSIONS);

        return [
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', 'in:'.self::CATEGORIES],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'ticket_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'daily_capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'rating' => ['nullable', 'numeric', 'between:0,5'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'facilities' => ['nullable', 'array', 'max:12'],
            'facilities.*' => ['string', 'max:40'],
            'cover' => [$creating ? 'required' : 'nullable', 'file', 'mimes:'.$mimes, 'max:4096'],
            'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['file', 'mimes:'.$mimes, 'max:4096'],
            'remove_photos' => ['nullable', 'array', 'max:20'],
            'remove_photos.*' => ['integer'],
        ];
    }

    private function attributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'city' => $data['city'],
            'province' => $data['province'],
            'category' => $data['category'],
            'description' => $data['description'],
            'ticket_price' => $data['ticket_price'] ?? null,
            'daily_capacity' => $data['daily_capacity'] ?? null,
            'rating' => $data['rating'] ?? 0,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'facilities' => array_values($data['facilities'] ?? []),
        ];
    }

    private function syncAdultTicket(Destination $destination): void
    {
        $price = (int) $destination->ticket_price;

        if ($price <= 0) {
            return;
        }

        DestinationTicketType::query()->updateOrCreate(
            ['destination_id' => $destination->id, 'code' => 'adult'],
            ['name' => 'Adult', 'price' => $price, 'is_active' => true, 'sort_order' => 1]
        );
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'destination';
        $slug = $base;
        $counter = 2;

        while (Destination::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
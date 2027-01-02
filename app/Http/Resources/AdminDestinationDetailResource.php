<?php

namespace App\Http\Resources;

use App\Models\Destination;
use Illuminate\Http\Request;

class AdminDestinationDetailResource extends AdminDestinationResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'description' => $this->description,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'facilities' => $this->facilities ?? [],
            'daily_capacity' => $this->daily_capacity,
            'photos' => $this->photos
                ->map(fn ($photo) => [
                    'id' => $photo->id,
                    'url' => Destination::publicUrl($photo->path),
                ])
                ->values(),
        ]);
    }
}
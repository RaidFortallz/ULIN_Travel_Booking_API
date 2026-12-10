<?php

namespace App\Http\Resources;

use App\Models\Destination;
use Illuminate\Http\Request;


class DestinationDetailResource extends DestinationResource
{
    
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'description' => $this->description,
            'ticket_price' => $this->ticket_price,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'facilities' => $this->facilities ?? [],
            'photos' => $this->photos
                ->map(fn ($photo) => Destination::publicUrl($photo->path))
                ->filter()
                ->values(),
        ]);
    }
}

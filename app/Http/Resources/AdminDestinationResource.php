<?php

namespace App\Http\Resources;

use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminDestinationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->slug,
            'name' => $this->name,
            'city' => $this->city,
            'province' => $this->province,
            'category' => $this->category,
            'rating' => $this->rating,
            'is_active' => (bool) $this->is_active,
            'ticket_price' => $this->ticket_price,
            'cover_url' => Destination::publicUrl($this->cover_image),
            'bookings_count' => (int) ($this->bookings_count ?? 0),
        ];
    }
}
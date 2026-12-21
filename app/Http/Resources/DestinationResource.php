<?php

namespace App\Http\Resources;

use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DestinationResource extends JsonResource
{
    
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->slug,
            'name' => $this->name,
            'city' => $this->city,
            'province' => $this->province,
            'location' => $this->city.', '.$this->province,
            'category' => $this->category,
            'rating' => $this->rating,
            'reviews_count' => $this->reviews_count,
            'ticket_price' => $this->ticket_price,
            'cover_url' => Destination::publicUrl($this->cover_image),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}

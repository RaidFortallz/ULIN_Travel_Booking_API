<?php

namespace App\Http\Resources;

use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $destination = $this->snapshot['destination'] ?? [];

        return [
            'code' => $this->code,
            'status' => $this->status,
            'destination' => [
                'id' => $destination['slug'] ?? null,
                'name' => $destination['name'] ?? null,
                'city' => $destination['city'] ?? null,
                'province' => $destination['province'] ?? null,
                'category' => $destination['category'] ?? null,
                'cover_url' => Destination::publicUrl($destination['cover_image'] ?? null),
            ],
            'visit_date' => $this->visit_date->toDateString(),
            'participants' => $this->participants,
            'total' => $this->total,
            'currency' => $this->currency,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
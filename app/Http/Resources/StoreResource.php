<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'store_name' => $this->store_name,
            'address' => $this->address,
            'district' => $this->district,
            'pickup_hours' => $this->pickup_hours,
            'maps_url' => $this->maps_url,
            'is_open' => (bool) $this->is_open,
            'average_rating' => (float) $this->average_rating,
            'rating_count' => (int) $this->rating_count,
            'phone' => $this->whenLoaded('user', fn () => $this->user?->phone),
        ];
    }
}

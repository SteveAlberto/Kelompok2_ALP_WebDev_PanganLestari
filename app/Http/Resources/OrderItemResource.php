<?php

namespace App\Http\Resources;

use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $media = app(MediaStorageService::class);
        $photoUrl = $this->relationLoaded('product') && $this->product
            ? $media->url($this->product->photo_path)
            : null;

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->product_name,
            'unit' => $this->unit,
            'quantity' => (int) $this->quantity,
            'original_price_at_order' => (int) $this->original_price_at_order,
            'price_at_order' => (int) $this->price_at_order,
            'weight_kg_per_unit' => (float) $this->weight_kg_per_unit,
            'pickup_start' => substr((string) $this->pickup_start, 0, 5),
            'pickup_deadline' => substr((string) $this->pickup_deadline, 0, 5),
            'photo_url' => $photoUrl,
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Services\MediaStorageService;
use App\Support\WeightFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $media = app(MediaStorageService::class);
        $photo1 = $media->url($this->photo_path);
        $photo2 = $media->url($this->photo_2_path);

        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'name' => $this->name,
            'unit' => $this->unit,
            'stock_unit_label' => WeightFormatter::stockUnitLabel($this->unit),
            'weight_kg_per_unit' => WeightFormatter::kgPerUnit($this->unit),
            'photo_url' => $photo1,
            'photo_2_url' => $photo2,
            'photo_urls' => array_values(array_filter([$photo1, $photo2])),
            'condition_note' => $this->condition_note,
            'description' => $this->description,
            'original_price' => (int) $this->original_price,
            'discount_price' => (int) $this->discount_price,
            'discount_percent' => (int) $this->discount_percent,
            'stock' => (int) $this->stock,
            'available_date' => $this->available_date?->toDateString(),
            'pickup_start' => substr((string) $this->pickup_start, 0, 5),
            'pickup_deadline' => substr((string) $this->pickup_deadline, 0, 5),
            'status' => $this->status,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'store' => new StoreResource($this->whenLoaded('store')),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'updated_at' => $this->updated_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreRatingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $itemsSummary = null;
        if ($this->relationLoaded('order') && $this->order?->relationLoaded('items')) {
            $first = $this->order->items->first();
            if ($first) {
                $itemsSummary = "{$first->product_name} · {$first->unit}";
            }
        }

        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'rating' => (int) $this->rating,
            'tags' => array_values((array) ($this->tags ?? [])),
            'comment' => $this->comment,
            'buyer_name' => $this->whenLoaded('buyer', fn () => $this->buyer?->name),
            'product_label' => $itemsSummary,
            'created_at' => $this->created_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
        ];
    }
}

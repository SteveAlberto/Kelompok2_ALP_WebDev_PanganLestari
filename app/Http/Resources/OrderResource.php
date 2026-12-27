<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'status' => $this->status,
            'total_price' => (int) $this->total_price,
            'session_deadline_at' => $this->session_deadline_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'pickup_expires_at' => $this->pickup_expires_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'is_extended' => (bool) $this->is_extended,
            'can_extend' => $this->canExtend(),
            'payment_method' => $this->payment_method,
            'verified_at' => $this->verified_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'cancelled_by' => $this->cancelled_by,
            'has_rated' => $this->relationLoaded('rating') ? $this->rating !== null : false,
            'user_rating' => $this->relationLoaded('rating') ? $this->rating?->rating : null,
            'has_reported' => $this->relationLoaded('report') ? $this->report !== null : false,
            'store' => new StoreResource($this->whenLoaded('store')),
            'buyer' => $this->whenLoaded('buyer', fn () => [
                'id' => $this->buyer?->id,
                'name' => $this->buyer?->name,
                'phone' => $this->buyer?->phone,
            ]),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
        ];
    }
}

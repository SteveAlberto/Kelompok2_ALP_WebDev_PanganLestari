<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'district' => $this->district,
            'role' => $this->role?->name ?? '',
            'store' => $this->whenLoaded('store', fn () => $this->store ? new StoreResource($this->store) : null),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
        ];
    }
}

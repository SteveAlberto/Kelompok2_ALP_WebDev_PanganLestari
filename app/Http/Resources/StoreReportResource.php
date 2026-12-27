<?php

namespace App\Http\Resources;

use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $media = app(MediaStorageService::class);

        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'store_id' => $this->store_id,
            'reason' => $this->reason,
            'description' => $this->description,
            'photo_url' => $media->url($this->photo_path),
            'status' => $this->status,
            'admin_note' => $this->admin_note,
            'reviewed_at' => $this->reviewed_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'created_at' => $this->created_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
        ];
    }
}

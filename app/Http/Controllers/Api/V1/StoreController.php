<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoreRatingResource;
use App\Http\Resources\StoreResource;
use App\Services\StoreReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function __construct(
        private readonly StoreReviewService $reviewService,
    ) {}

    public function ratings(Request $request, int $id): JsonResponse
    {
        $limit = (int) $request->query('limit', 15);
        $result = $this->reviewService->getStoreRatings($id, $limit);
        $paginator = $result['ratings'];

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar ulasan lapak.',
            'data' => StoreRatingResource::collection($paginator->items()),
            'store' => new StoreResource($result['store']),
            'summary' => $result['summary'],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}

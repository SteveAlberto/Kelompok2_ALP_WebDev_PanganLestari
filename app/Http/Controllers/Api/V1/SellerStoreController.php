<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\UpdateStoreRequest;
use App\Http\Requests\Store\UpdateStoreStatusRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StoreResource;
use App\Services\DomainException;
use App\Services\ProductService;
use App\Services\StoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerStoreController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
        private readonly ProductService $productService,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $store->loadMissing('user');
        $summary = $this->storeService->getDashboardSummary($store);
        $rawLimit = $request->query('limit') ?? $request->query('per_page', 20);
        $limit = is_scalar($rawLimit) ? min(max((int) $rawLimit, 1), 50) : 20;
        $products = $this->productService->listSellerProducts($store, $limit);

        return response()->json([
            'status' => 'success',
            'message' => 'Ringkasan dasbor lapak.',
            'data' => ProductResource::collection($products->items()),
            'store' => new StoreResource($store),
            'summary' => $summary,
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function update(UpdateStoreRequest $request): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $updated = $this->storeService->updateStore($store, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Profil lapak berhasil diperbarui.',
            'data' => new StoreResource($updated),
        ]);
    }

    public function updateStatus(UpdateStoreStatusRequest $request): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $updated = $this->storeService->updateStatus(
            $store,
            (bool) $request->validated('is_open')
        );

        return response()->json([
            'status' => 'success',
            'message' => $updated->is_open
                ? 'Lapak dibuka untuk menerima pesanan.'
                : 'Lapak ditutup sementara.',
            'data' => new StoreResource($updated),
        ]);
    }
}

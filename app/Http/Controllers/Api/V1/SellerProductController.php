<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\DomainException;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    public function store(StoreProductRequest $request): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $product = $this->productService->createProduct(
            $store,
            $request->validated(),
            $request->file('photo'),
            $request->file('photo_2')
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil ditambahkan ke lapak.',
            'data' => new ProductResource($product),
        ], 201);
    }

    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $product = Product::find($id);
        if (! $product) {
            throw new DomainException('PRODUCT_NOT_FOUND', 'Produk tidak ditemukan.', 404);
        }

        $updated = $this->productService->updateProduct(
            $product,
            $store,
            $request->validated(),
            $request->file('photo'),
            $request->file('photo_2')
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil diperbarui.',
            'data' => new ProductResource($updated),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $product = Product::find($id);
        if (! $product) {
            throw new DomainException('PRODUCT_NOT_FOUND', 'Produk tidak ditemukan.', 404);
        }

        $this->productService->deleteProduct($product, $store);

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil dihapus dari lapak.',
            'data' => null,
        ]);
    }
}

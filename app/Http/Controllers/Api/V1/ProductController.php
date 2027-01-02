<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    public function categories(): JsonResponse
    {
        $categories = Category::orderBy('id')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar kategori bahan baku.',
            'data' => CategoryResource::collection($categories),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'search',
            'district',
            'category_id',
            'category_ids',
            'store_id',
            'ids',
            'available_now',
            'sort',
        ]);

        $limit = (int) ($request->query('limit') ?? $request->query('per_page', 15));
        $paginator = $this->productService->listCatalog($filters, $limit);

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar katalog bahan baku segar.',
            'data' => ProductResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $product = $this->productService->getPublicProduct($id);

        return response()->json([
            'status' => 'success',
            'message' => 'Detail bahan baku.',
            'data' => new ProductResource($product),
        ]);
    }
}

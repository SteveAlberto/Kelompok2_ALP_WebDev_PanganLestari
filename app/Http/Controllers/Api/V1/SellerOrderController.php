<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\VerifyOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\DomainException;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerOrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $filters = $request->only(['period', 'status', 'search']);
        $limit = (int) $request->query('limit', 20);
        $result = $this->orderService->listSellerOrders($store, $filters, $limit);
        $paginator = $result['orders'];

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar pesanan lapak.',
            'data' => OrderResource::collection($paginator->items()),
            'summary' => $result['summary'],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function check(Request $request, string $order_code): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $order = $this->orderService->checkOrderByCode($store, $order_code);

        return response()->json([
            'status' => 'success',
            'message' => 'Pesanan siap diambil dan valid untuk diverifikasi.',
            'data' => new OrderResource($order),
        ]);
    }

    public function verify(VerifyOrderRequest $request, string $order_code): JsonResponse
    {
        $store = $request->user()->store;
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Profil lapak penjual belum ditemukan.', 404);
        }

        $order = $this->orderService->verifyOrderByCode(
            $store,
            $order_code,
            $request->validated('payment_method')
        );

        return response()->json([
            'status' => 'success',
            'message' => "Pesanan {$order->order_code} berhasil diverifikasi dan lunas.",
            'data' => new OrderResource($order),
        ]);
    }
}

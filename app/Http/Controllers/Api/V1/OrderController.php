<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\StoreRatingRequest;
use App\Http\Requests\Order\StoreReportRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\StoreRatingResource;
use App\Http\Resources\StoreReportResource;
use App\Services\ImpactService;
use App\Services\OrderService;
use App\Services\StoreReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly StoreReviewService $reviewService,
        private readonly ImpactService $impactService,
    ) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder($request->user(), $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => "Pesanan berhasil dibuat dengan kode {$order->order_code}.",
            'data' => new OrderResource($order),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $buyer = $request->user();
        $status = $request->query('status');
        $limit = (int) $request->query('limit', 20);

        $paginator = $this->orderService->listBuyerOrders($buyer, $status, $limit);
        $impact = $this->impactService->getBuyerImpact($buyer);

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar pesanan pembeli.',
            'data' => OrderResource::collection($paginator->items()),
            'impact' => $impact,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $order = $this->orderService->getBuyerOrder($request->user(), $id);

        return response()->json([
            'status' => 'success',
            'message' => 'Detail pesanan.',
            'data' => new OrderResource($order),
        ]);
    }

    public function extend(Request $request, int $id): JsonResponse
    {
        $order = $this->orderService->extendOrder($request->user(), $id);

        return response()->json([
            'status' => 'success',
            'message' => 'Waktu pengambilan berhasil diperpanjang +45 menit.',
            'data' => new OrderResource($order),
        ]);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $order = $this->orderService->cancelOrder($request->user(), $id);

        return response()->json([
            'status' => 'success',
            'message' => "Pesanan {$order->order_code} berhasil dibatalkan dan stok dikembalikan.",
            'data' => new OrderResource($order),
        ]);
    }

    public function rate(StoreRatingRequest $request, int $id): JsonResponse
    {
        $rating = $this->reviewService->submitRating(
            $request->user(),
            $id,
            $request->validated()
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Terima kasih, penilaian Anda berhasil disimpan.',
            'data' => new StoreRatingResource($rating),
        ], 201);
    }

    public function report(StoreReportRequest $request, int $id): JsonResponse
    {
        $report = $this->reviewService->submitReport(
            $request->user(),
            $id,
            $request->validated(),
            $request->file('photo')
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Laporan kendala berhasil dikirim dan akan ditinjau tim PanganLestari.',
            'data' => new StoreReportResource($report),
        ], 201);
    }
}

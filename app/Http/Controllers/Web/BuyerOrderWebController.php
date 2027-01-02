<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\StoreRatingRequest;
use App\Http\Requests\Order\StoreReportRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\AuthService;
use App\Services\DomainException;
use App\Services\ImpactService;
use App\Services\MediaStorageService;
use App\Services\OrderService;
use App\Services\StoreReviewService;
use App\Services\StoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BuyerOrderWebController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly StoreReviewService $reviewService,
        private readonly ImpactService $impactService,
        private readonly AuthService $authService,
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $buyer = $request->user();
        $tab = is_scalar($request->query('tab')) ? (string) $request->query('tab') : 'aktif';
        $impact = $this->impactService->getBuyerImpact($buyer);

        $activePaginator = $this->orderService->listBuyerOrders($buyer, 'active', 50, 'active_page');

        if ($tab === 'riwayat') {
            $statusFilter = is_scalar($request->query('status')) ? (string) $request->query('status') : '';
            if (! in_array($statusFilter, ['', 'completed', 'cancelled', 'expired'], true)) {
                $statusFilter = '';
            }

            $historyQueryStatus = $statusFilter === '' ? 'history' : $statusFilter;
            $historyPaginator = $this->orderService->listBuyerOrders($buyer, $historyQueryStatus, 50, 'page');

            if ($historyPaginator->currentPage() > $historyPaginator->lastPage() && $historyPaginator->total() > 0) {
                Session::reflash();

                return redirect()->route('orders.index', array_merge(
                    $request->query(),
                    ['page' => $historyPaginator->lastPage()]
                ));
            }

            $historyOrders = collect($historyPaginator->items())->map(fn (Order $o) => $this->formatOrder($o))->all();

            return view('buyer.orders-history', [
                'historyOrders' => $historyOrders,
                'historyPaginator' => $historyPaginator,
                'activeOrderCount' => $activePaginator->total(),
                'activeStatus' => $statusFilter,
                'impact' => $impact,
            ]);
        }

        if ($activePaginator->currentPage() > $activePaginator->lastPage() && $activePaginator->total() > 0) {
            Session::reflash();

            return redirect()->route('orders.index', array_merge(
                $request->query(),
                ['active_page' => $activePaginator->lastPage()]
            ));
        }

        $activeOrders = collect($activePaginator->items())->map(fn (Order $o) => $this->formatOrder($o))->all();

        return view('buyer.orders-active', [
            'activeOrders' => $activeOrders,
            'impact' => $impact,
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        try {
            $order = $this->orderService->createOrder($request->user(), $request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->route('orders.index')
                ->with('error_code', $e->errorCode())
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.index')
            ->with('success', "Pesanan berhasil dibuat dengan kode {$order->order_code}.")
            ->with('clear_cart', true);
    }

    public function extend(Request $request, int $id): RedirectResponse
    {
        try {
            $this->orderService->extendOrder($request->user(), $id);
        } catch (DomainException $e) {
            return redirect()
                ->route('orders.index')
                ->with('error_code', $e->errorCode())
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.index')
            ->with('success', 'Waktu pengambilan berhasil diperpanjang +45 menit.');
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        try {
            $order = $this->orderService->cancelOrder($request->user(), $id);
        } catch (DomainException $e) {
            return redirect()
                ->route('orders.index')
                ->with('error_code', $e->errorCode())
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.index', ['tab' => 'riwayat'])
            ->with('success', "Pesanan {$order->order_code} dibatalkan dan stok dikembalikan.");
    }

    public function rate(StoreRatingRequest $request, int $id): RedirectResponse
    {
        try {
            $this->reviewService->submitRating($request->user(), $id, $request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->route('orders.index', ['tab' => 'riwayat'])
                ->with('error_code', $e->errorCode())
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.index', ['tab' => 'riwayat'])
            ->with('success', 'Terima kasih, penilaianmu berhasil disimpan.');
    }

    public function report(StoreReportRequest $request, int $id): RedirectResponse
    {
        try {
            $this->reviewService->submitReport(
                $request->user(),
                $id,
                $request->validated(),
                $request->file('photo')
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('orders.index', ['tab' => 'riwayat'])
                ->withErrors($e->errors())
                ->with('error', $e->getMessage());
        } catch (DomainException $e) {
            return redirect()
                ->route('orders.index', ['tab' => 'riwayat'])
                ->with('error_code', $e->errorCode())
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.index', ['tab' => 'riwayat'])
            ->with('success', 'Laporanmu telah dikirim dan akan ditinjau tim PanganLestari.');
    }

    public function account(Request $request): View
    {
        $buyer = $request->user();
        $impact = $this->impactService->getBuyerImpact($buyer);
        $now = Carbon::now('Asia/Makassar');
        $activeOrderCount = Order::where('buyer_id', $buyer->id)
            ->where('status', 'ready_pickup')
            ->where('pickup_expires_at', '>', $now)
            ->count();

        return view('buyer.account', [
            'profile' => [
                'name' => $buyer->name,
                'phone' => $buyer->phone,
                'district' => $buyer->district,
            ],
            'impact' => $impact,
            'districts' => StoreService::MAKASSAR_DISTRICTS,
            'activeOrderCount' => $activeOrderCount,
        ]);
    }

    public function updateAccount(UpdateProfileRequest $request): RedirectResponse
    {
        try {
            $this->authService->updateProfile($request->user(), $request->validated());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()
            ->route('account.index')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    private function formatOrder(Order $order): array
    {
        $order->loadMissing(['store.user', 'items.product', 'rating', 'report']);
        $store = $order->store;
        $createdAt = $order->created_at?->copy()->timezone('Asia/Makassar');

        $maxItemStart = $order->items->pluck('pickup_start')->filter()->max();
        $minItemDeadline = $order->items->pluck('pickup_deadline')->filter()->min();
        $sessionWindow = ($maxItemStart && $minItemDeadline)
            ? str_replace(':', '.', substr((string) $maxItemStart, 0, 5)) . '–' . str_replace(':', '.', substr((string) $minItemDeadline, 0, 5)) . ' WITA'
            : ($store?->pickup_hours ?? '08.00–19.00 WITA');

        return [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'status' => $order->status,
            'total_price' => (int) $order->total_price,
            'session_window' => $sessionWindow,
            'session_deadline_at' => $order->session_deadline_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'pickup_expires_at' => $order->pickup_expires_at?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'is_extended' => (bool) $order->is_extended,
            'can_extend' => $order->canExtend(),
            'cancelled_by' => $order->cancelled_by,
            'display_date' => $createdAt ? $createdAt->translatedFormat('d M, H.i') : '',
            'has_rated' => $order->rating !== null,
            'user_rating' => $order->rating?->rating,
            'has_reported' => $order->report !== null,
            'store' => [
                'id' => $store?->id,
                'store_name' => $store?->store_name,
                'address' => $store?->address,
                'district' => $store?->district,
                'phone' => $store?->user?->phone,
                'maps_url' => $store?->maps_url,
            ],
            'items' => $order->items->map(function (OrderItem $item) {
                $product = $item->product;

                return [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name,
                    'unit' => $item->unit,
                    'quantity' => (int) $item->quantity,
                    'original_price_at_order' => (int) $item->original_price_at_order,
                    'price_at_order' => (int) $item->price_at_order,
                    'current_original_price' => (int) ($product?->original_price ?? $item->original_price_at_order),
                    'current_discount_price' => (int) ($product?->discount_price ?? $item->price_at_order),
                    'weight_kg_per_unit' => (float) $item->weight_kg_per_unit,
                    'max_stock' => (int) ($product?->stock ?? 0),
                    'photo_url' => $this->mediaStorage->url($product?->photo_path),
                    'pickup_start' => substr((string) $item->pickup_start, 0, 5),
                    'pickup_deadline' => substr((string) $item->pickup_deadline, 0, 5),
                ];
            })->all(),
        ];
    }
}

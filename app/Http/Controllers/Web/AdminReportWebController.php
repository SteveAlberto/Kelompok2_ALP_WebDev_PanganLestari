<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\StoreReport;
use App\Services\DomainException;
use App\Services\MediaStorageService;
use App\Services\StoreReviewService;
use App\Services\StoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminReportWebController extends Controller
{
    private const REASON_LABELS = [
        'bahan_busuk' => 'Bahan sudah busuk / tidak layak konsumsi',
        'foto_tidak_sesuai' => 'Kualitas / foto tidak sesuai deskripsi',
        'harga_tidak_sesuai' => 'Harga tidak sesuai saat diambil',
        'lapak_tutup' => 'Lapak tutup saat jam pengambilan',
        'lainnya' => 'Kendala lainnya',
    ];

    public function __construct(
        private readonly StoreReviewService $reviewService,
        private readonly MediaStorageService $mediaStorage,
        private readonly StoreService $storeService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $activeStatus = is_scalar($request->query('status')) ? (string) $request->query('status') : 'pending';
        if (! in_array($activeStatus, ['pending', 'resolved', 'dismissed'], true)) {
            $activeStatus = 'pending';
        }
        $searchQuery = is_scalar($request->query('q')) ? trim((string) $request->query('q')) : '';

        $data = $this->reviewService->listAdminReports($activeStatus, $searchQuery, 20);
        $reportsPaginator = $data['reports'];

        if ($reportsPaginator->currentPage() > $reportsPaginator->lastPage() && $reportsPaginator->total() > 0) {
            Session::reflash();

            return redirect()->route('admin.reports', array_merge(
                $request->query(),
                ['page' => $reportsPaginator->lastPage()]
            ));
        }

        $reports = collect($reportsPaginator->items())->map(function (StoreReport $r) {
            $order = $r->order;
            $createdAt = $r->created_at?->copy()->timezone('Asia/Makassar');
            $reviewedAt = $r->reviewed_at?->copy()->timezone('Asia/Makassar');

            $orderStatusLabel = match ($order?->status) {
                'completed' => 'Lunas · Diambil ' . ($order->verified_at?->copy()->timezone('Asia/Makassar')->format('H.i') ?? '') . ' WITA',
                'cancelled' => 'Dibatalkan Pembeli',
                'expired' => 'Kedaluwarsa',
                default => '-',
            };

            $paymentLabel = match ($order?->payment_method) {
                'qris_lapak' => 'QRIS Lapak',
                'tunai' => 'Tunai',
                default => '-',
            };

            return (object) [
                'id' => $r->id,
                'order_code' => $order?->order_code ?? '-',
                'status' => $r->status,
                'reason' => self::REASON_LABELS[$r->reason] ?? $r->reason,
                'reason_code' => $r->reason,
                'description' => $r->description,
                'photo_url' => $this->mediaStorage->url($r->photo_path),
                'store_id' => $r->store_id,
                'store_name' => $r->store?->store_name ?? '-',
                'store_district' => $r->store?->district ?? '-',
                'store_suspended' => (bool) ($r->store?->admin_suspended ?? false),
                'reporter_name' => $r->buyer?->name ?? 'Pembeli',
                'reporter_phone' => $r->buyer?->phone ?? '-',
                'item_summary' => $order
                    ? $order->items->map(fn (OrderItem $i) => "{$i->product_name} ({$i->unit}) × {$i->quantity}")->implode(', ')
                    : '-',
                'order_status_label' => $orderStatusLabel,
                'total_price' => (int) ($order?->total_price ?? 0),
                'payment_method_label' => $paymentLabel,
                'created_at_label' => $createdAt ? $createdAt->translatedFormat('d M Y, H.i') . ' WITA' : '',
                'admin_note' => $r->admin_note,
                'reviewed_at_label' => $reviewedAt ? $reviewedAt->translatedFormat('d M Y, H.i') . ' WITA' : null,
            ];
        })->all();

        $suspendedStores = Store::where('admin_suspended', true)
            ->orderBy('store_name')
            ->get();

        return view('admin.reports', [
            'activeStatus' => $activeStatus,
            'searchQuery' => $searchQuery,
            'counts' => $data['counts'],
            'reports' => $reports,
            'reportsPaginator' => $reportsPaginator,
            'suspendedStores' => $suspendedStores,
        ]);
    }

    public function unsuspendStore(int $id): RedirectResponse
    {
        $store = Store::findOrFail($id);

        try {
            $this->storeService->unsuspendStore($store);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Penangguhan lapak \"{$store->store_name}\" dicabut. Penjual kini dapat membuka lapaknya kembali.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['resolved', 'dismissed'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
            'close_store' => ['nullable', 'boolean'],
        ]);

        try {
            $this->reviewService->moderateReport(
                $request->user(),
                $id,
                $validated['status'],
                $validated['admin_note'] ?? null,
                (bool) ($validated['close_store'] ?? false)
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = $validated['status'] === 'resolved'
            ? 'ditindak & ditandai Resolved'
            : 'ditolak (Dismissed)';

        $paddedId = str_pad((string) $id, 3, '0', STR_PAD_LEFT);

        return redirect()
            ->route('admin.reports', ['status' => $validated['status']])
            ->with('success', "Laporan #RPT-{$paddedId} berhasil {$label}.");
    }
}

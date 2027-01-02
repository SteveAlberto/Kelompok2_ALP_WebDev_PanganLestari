<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\StoreRating;
use App\Services\StoreReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class StoreReviewWebController extends Controller
{
    private const TAG_LABELS = [
        'sesuai_foto' => 'Sesuai foto',
        'layak_masak' => 'Layak masak',
        'penjual_ramah' => 'Penjual ramah',
        'ambil_cepat' => 'Ambil cepat',
    ];

    public function __construct(
        private readonly StoreReviewService $reviewService,
    ) {}

    public function ratings(Request $request, int|string $store): View|RedirectResponse
    {
        if (! is_numeric($store) || (int) $store <= 0) {
            abort(404);
        }

        $storeModel = Store::findOrFail((int) $store);
        $ratingFilter = is_scalar($request->query('rating')) ? (string) $request->query('rating') : 'all';
        if (! in_array($ratingFilter, ['all', '5', '4', '3'], true)) {
            $ratingFilter = 'all';
        }

        $result = $this->reviewService->getStoreRatings(
            $storeModel->id,
            20,
            $ratingFilter === 'all' ? null : $ratingFilter
        );

        if ($result['ratings']->currentPage() > $result['ratings']->lastPage() && $result['ratings']->total() > 0) {
            Session::reflash();

            return redirect()->route('stores.ratings', array_merge(
                $request->query(),
                ['store' => $storeModel->id, 'page' => $result['ratings']->lastPage()]
            ));
        }

        $summary = $result['summary'];

        $summaryChips = [];
        foreach ($summary['tag_counts'] as $tag => $count) {
            if ($count > 0) {
                $label = self::TAG_LABELS[$tag] ?? $tag;
                $summaryChips[] = "{$label} ({$count})";
            }
        }

        $reviews = collect($result['ratings']->items())->map(function (StoreRating $r) {
            $firstItem = $r->order?->items->first();
            $productLabel = $firstItem
                ? "{$firstItem->product_name} · {$firstItem->unit}"
                : 'Pesanan PanganLestari';

            return (object) [
                'buyer_name' => $r->buyer?->name ?? 'Pembeli',
                'created_at_label' => $r->created_at?->copy()->timezone('Asia/Makassar')->diffForHumans() ?? '',
                'rating' => (int) $r->rating,
                'tags' => array_values((array) ($r->tags ?? [])),
                'product_label' => $productLabel,
                'comment' => $r->comment,
            ];
        })->all();

        $storeObj = (object) [
            'id' => $storeModel->id,
            'slug' => (string) $storeModel->id,
            'store_name' => $storeModel->store_name,
            'address' => $storeModel->address,
            'district' => $storeModel->district,
            'average_rating' => (float) $storeModel->average_rating,
            'rating_avg' => (float) $storeModel->average_rating,
            'rating_count' => (int) $storeModel->rating_count,
        ];

        $backSessionKey = "ratings_back_url_{$storeModel->id}";
        $referer = $request->headers->get('referer');
        if (is_string($referer) && $referer !== '') {
            $parsed = parse_url($referer);
            $sameHost = ! isset($parsed['host']) || strcasecmp($parsed['host'], $request->getHost()) === 0;
            $refPath = $parsed['path'] ?? '';
            $isSameRatingsPage = preg_match('#^/(toko|lapak)/' . $storeModel->id . '/ulasan/?$#', $refPath) === 1;
            if ($sameHost && ! $isSameRatingsPage && $refPath !== '') {
                $safeBack = $refPath . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
                Session::put($backSessionKey, $safeBack);
            }
        }

        $defaultBackUrl = match ($request->user()?->roleName()) {
            'seller' => route('seller.dashboard'),
            'admin' => route('admin.reports'),
            default => route('catalog.index'),
        };
        $backUrl = Session::get($backSessionKey, $defaultBackUrl);

        return view('stores.ratings', [
            'store' => $storeObj,
            'summary' => $summary,
            'breakdown' => $summary['breakdown'],
            'summaryChips' => $summaryChips,
            'reviews' => $reviews,
            'ratings' => $reviews,
            'ratingsPaginator' => $result['ratings'],
            'activeRatingFilter' => $ratingFilter,
            'backUrl' => $backUrl,
        ]);
    }
}

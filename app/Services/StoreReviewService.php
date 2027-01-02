<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use App\Models\StoreRating;
use App\Models\StoreReport;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StoreReviewService
{
    public const ALLOWED_TAGS = [
        'sesuai_foto',
        'layak_masak',
        'penjual_ramah',
        'ambil_cepat',
    ];

    public const ALLOWED_REASONS = [
        'bahan_busuk',
        'foto_tidak_sesuai',
        'harga_tidak_sesuai',
        'lapak_tutup',
        'lainnya',
    ];

    public function __construct(
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function submitRating(User $buyer, int $orderId, array $data): StoreRating
    {
        try {
            return DB::transaction(function () use ($buyer, $orderId, $data) {
                $order = Order::where('id', $orderId)->lockForUpdate()->first();
                if (! $order) {
                    throw new DomainException('ORDER_NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
                }

                if ((int) $order->buyer_id !== (int) $buyer->id) {
                    throw new DomainException('FORBIDDEN_ORDER', 'Pesanan ini bukan milik Anda.', 403);
                }

                if ($order->status !== 'completed') {
                    throw new DomainException(
                        'ORDER_NOT_COMPLETED',
                        'Rating hanya dapat diberikan setelah pesanan selesai diambil.',
                        400
                    );
                }

                Store::where('id', $order->store_id)->lockForUpdate()->first();

                if (StoreRating::where('order_id', $order->id)->exists()) {
                    throw new DomainException(
                        'ALREADY_RATED',
                        'Pesanan ini sudah pernah diberi ulasan.',
                        409
                    );
                }

                $rating = StoreRating::create([
                    'order_id' => $order->id,
                    'store_id' => $order->store_id,
                    'buyer_id' => $buyer->id,
                    'rating' => (int) $data['rating'],
                    'tags' => array_values($data['tags'] ?? []),
                    'comment' => filled($data['comment'] ?? null) ? trim((string) $data['comment']) : null,
                    'created_at' => Carbon::now('Asia/Makassar'),
                ]);

                $stats = StoreRating::where('store_id', $order->store_id)
                    ->selectRaw('COUNT(*) as rating_count, COALESCE(AVG(rating), 0) as average_rating')
                    ->first();

                Store::where('id', $order->store_id)->update([
                    'average_rating' => round((float) ($stats->average_rating ?? 0), 2),
                    'rating_count' => (int) ($stats->rating_count ?? 0),
                ]);

                return $rating->load(['buyer', 'order.items']);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw new DomainException(
                'ALREADY_RATED',
                'Pesanan ini sudah pernah diberi ulasan.',
                409
            );
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new DomainException(
                    'ALREADY_RATED',
                    'Pesanan ini sudah pernah diberi ulasan.',
                    409
                );
            }
            throw $e;
        }
    }

    public function submitReport(
        User $buyer,
        int $orderId,
        array $data,
        ?UploadedFile $photo = null
    ): StoreReport {
        $orderPreview = Order::find($orderId);
        if (! $orderPreview) {
            throw new DomainException('ORDER_NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
        }

        if ((int) $orderPreview->buyer_id !== (int) $buyer->id) {
            throw new DomainException('FORBIDDEN_ORDER', 'Pesanan ini bukan milik Anda.', 403);
        }

        if ($orderPreview->status === 'ready_pickup') {
            throw new DomainException(
                'ORDER_STILL_ACTIVE',
                'Laporan kendala hanya dapat dikirim untuk pesanan pada riwayat (selesai, dibatalkan, atau kedaluwarsa).',
                400
            );
        }

        if (StoreReport::where('order_id', $orderPreview->id)->exists()) {
            throw new DomainException(
                'ALREADY_REPORTED',
                'Pesanan ini sudah pernah dilaporkan sebelumnya.',
                409
            );
        }

        if (($data['reason'] ?? '') === 'lainnya' && blank($data['description'] ?? null)) {
            throw ValidationException::withMessages([
                'description' => ['Keterangan wajib diisi apabila alasan laporan adalah lainnya.'],
            ]);
        }

        if ($orderPreview->status !== 'completed' && in_array($data['reason'] ?? '', ['bahan_busuk', 'foto_tidak_sesuai'], true)) {
            throw ValidationException::withMessages([
                'reason' => ['Alasan kualitas bahan atau kesesuaian foto hanya berlaku untuk pesanan yang sudah selesai diambil.'],
            ]);
        }

        $photoPath = null;
        if ($photo) {
            try {
                $photoPath = $this->mediaStorage->upload($photo, 'reports');
            } catch (ConnectionException|RuntimeException $e) {
                Log::error('Report photo upload failed', ['order_id' => $orderId, 'error' => $e->getMessage()]);
                throw new DomainException(
                    'MEDIA_UPLOAD_FAILED',
                    'Gagal mengunggah foto bukti laporan. Silakan coba lagi beberapa saat.',
                    503
                );
            }
        }

        try {
            return DB::transaction(function () use ($buyer, $orderId, $data, $photoPath) {
                $order = Order::where('id', $orderId)->lockForUpdate()->first();
                if (! $order) {
                    throw new DomainException('ORDER_NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
                }

                if ((int) $order->buyer_id !== (int) $buyer->id) {
                    throw new DomainException('FORBIDDEN_ORDER', 'Pesanan ini bukan milik Anda.', 403);
                }

                if ($order->status === 'ready_pickup') {
                    throw new DomainException(
                        'ORDER_STILL_ACTIVE',
                        'Laporan kendala hanya dapat dikirim untuk pesanan pada riwayat (selesai, dibatalkan, atau kedaluwarsa).',
                        400
                    );
                }

                if ($order->status !== 'completed' && in_array($data['reason'] ?? '', ['bahan_busuk', 'foto_tidak_sesuai'], true)) {
                    throw ValidationException::withMessages([
                        'reason' => ['Alasan kualitas bahan atau kesesuaian foto hanya berlaku untuk pesanan yang sudah selesai diambil.'],
                    ]);
                }

                if (StoreReport::where('order_id', $order->id)->exists()) {
                    throw new DomainException(
                        'ALREADY_REPORTED',
                        'Pesanan ini sudah pernah dilaporkan sebelumnya.',
                        409
                    );
                }

                return StoreReport::create([
                    'order_id' => $order->id,
                    'store_id' => $order->store_id,
                    'buyer_id' => $buyer->id,
                    'reviewed_by' => null,
                    'reason' => $data['reason'],
                    'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
                    'photo_path' => $photoPath,
                    'status' => 'pending',
                    'created_at' => Carbon::now('Asia/Makassar'),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->deleteMediaQuietly($photoPath);
            throw new DomainException(
                'ALREADY_REPORTED',
                'Pesanan ini sudah pernah dilaporkan sebelumnya.',
                409
            );
        } catch (QueryException $e) {
            $this->deleteMediaQuietly($photoPath);
            if ((string) $e->getCode() === '23000') {
                throw new DomainException(
                    'ALREADY_REPORTED',
                    'Pesanan ini sudah pernah dilaporkan sebelumnya.',
                    409
                );
            }
            throw $e;
        } catch (\Throwable $e) {
            $this->deleteMediaQuietly($photoPath);
            throw $e;
        }
    }

    public function getStoreRatings(int $storeId, int $limit = 15, ?string $ratingFilter = null): array
    {
        $store = Store::find($storeId);
        if (! $store) {
            throw new DomainException('STORE_NOT_FOUND', 'Lapak tidak ditemukan.', 404);
        }

        $ratingCounts = StoreRating::where('store_id', $store->id)
            ->selectRaw('rating, COUNT(*) as aggregate')
            ->groupBy('rating')
            ->pluck('aggregate', 'rating');

        $total = (int) $ratingCounts->sum();

        $breakdown = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $count = (int) ($ratingCounts->get($star, 0));
            $breakdown[$star] = $total > 0 ? (int) round(($count / $total) * 100) : 0;
        }

        $tagCounts = array_fill_keys(self::ALLOWED_TAGS, 0);
        foreach (StoreRating::where('store_id', $store->id)->whereNotNull('tags')->select('tags')->cursor() as $row) {
            foreach ((array) ($row->tags ?? []) as $tag) {
                if (array_key_exists($tag, $tagCounts)) {
                    $tagCounts[$tag]++;
                }
            }
        }

        $limit = min(max($limit, 1), 50);
        $ratingsQuery = StoreRating::with(['buyer', 'order.items'])
            ->where('store_id', $store->id);

        if ($ratingFilter === '5') {
            $ratingsQuery->where('rating', 5);
        } elseif ($ratingFilter === '4') {
            $ratingsQuery->where('rating', 4);
        } elseif ($ratingFilter === '3') {
            $ratingsQuery->where('rating', '<=', 3);
        }

        $ratings = $ratingsQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($limit);

        return [
            'store' => $store,
            'summary' => [
                'average_rating' => (float) $store->average_rating,
                'rating_count' => (int) $store->rating_count,
                'breakdown' => $breakdown,
                'tag_counts' => $tagCounts,
            ],
            'ratings' => $ratings,
        ];
    }

    public function listAdminReports(?string $status = null, ?string $search = null, int $limit = 20): array
    {
        $statusCounts = StoreReport::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = (object) [
            'pending' => (int) $statusCounts->get('pending', 0),
            'resolved' => (int) $statusCounts->get('resolved', 0),
            'dismissed' => (int) $statusCounts->get('dismissed', 0),
        ];

        $query = StoreReport::with(['store', 'buyer', 'order.items', 'reviewer']);

        if ($status !== null && in_array($status, ['pending', 'resolved', 'dismissed'], true)) {
            $query->where('status', $status);
        }

        if ($search !== null && trim($search) !== '') {
            $needle = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(description) LIKE ?', [$needle])
                    ->orWhereHas('order', fn ($oq) => $oq->whereRaw('LOWER(order_code) LIKE ?', [$needle]))
                    ->orWhereHas('store', fn ($sq) => $sq->whereRaw('LOWER(store_name) LIKE ?', [$needle]))
                    ->orWhereHas('buyer', fn ($bq) => $bq->whereRaw('LOWER(name) LIKE ?', [$needle]));
            });
        }

        $limit = min(max($limit, 1), 50);
        $reports = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($limit);

        return [
            'reports' => $reports,
            'counts' => $counts,
        ];
    }

    public function moderateReport(User $admin, int $reportId, string $status, ?string $adminNote = null, bool $closeStore = false): StoreReport
    {
        if (! in_array($status, ['resolved', 'dismissed'], true)) {
            throw ValidationException::withMessages([
                'status' => ['Status moderasi hanya boleh resolved atau dismissed.'],
            ]);
        }

        return DB::transaction(function () use ($admin, $reportId, $status, $adminNote, $closeStore) {
            $report = StoreReport::where('id', $reportId)->lockForUpdate()->first();
            if (! $report) {
                throw new DomainException('REPORT_NOT_FOUND', 'Laporan tidak ditemukan.', 404);
            }

            if ($report->status !== 'pending') {
                throw new DomainException(
                    'REPORT_ALREADY_MODERATED',
                    'Laporan ini sudah ditinjau sebelumnya dan tidak dapat diubah kembali.',
                    409
                );
            }

            $report->update([
                'status' => $status,
                'reviewed_by' => $admin->id,
                'admin_note' => filled($adminNote) ? trim($adminNote) : null,
                'reviewed_at' => Carbon::now('Asia/Makassar'),
            ]);

            if ($status === 'resolved' && $closeStore) {
                Store::where('id', $report->store_id)->update([
                    'is_open' => false,
                    'admin_suspended' => true,
                ]);
            }

            return $report->fresh(['store', 'buyer', 'order.items', 'reviewer']);
        });
    }

    private function deleteMediaQuietly(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        try {
            $this->mediaStorage->delete($path);
        } catch (\Throwable $e) {
            Log::warning('Report media cleanup delete failed', ['path' => $path, 'error' => $e->getMessage()]);
        }
    }
}

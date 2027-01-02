<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Support\WeightFormatter;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class StoreService
{
    public const MAKASSAR_DISTRICTS = [
        'Biringkanaya',
        'Bontoala',
        'Kepulauan Sangkarrang',
        'Makassar',
        'Mamajang',
        'Manggala',
        'Mariso',
        'Panakkukang',
        'Rappocini',
        'Tallo',
        'Tamalanrea',
        'Tamalate',
        'Ujung Pandang',
        'Ujung Tanah',
        'Wajo',
    ];

    public function matchDistrict(?string $district): ?string
    {
        $needle = trim((string) $district);
        if ($needle === '') {
            return null;
        }

        foreach (self::MAKASSAR_DISTRICTS as $official) {
            if (strcasecmp($official, $needle) === 0) {
                return $official;
            }
        }

        return null;
    }

    public function normalizeDistrict(string $district): string
    {
        $matched = $this->matchDistrict($district);
        if ($matched === null) {
            throw ValidationException::withMessages([
                'district' => ['Kecamatan harus salah satu dari 15 kecamatan resmi Kota Makassar.'],
            ]);
        }

        return $matched;
    }

    public function validateMapsUrl(?string $mapsUrl): ?string
    {
        $url = trim((string) $mapsUrl);
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw ValidationException::withMessages([
                'maps_url' => ['Tautan Google Maps tidak valid.'],
            ]);
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';

        $allowed = $scheme === 'https' && (
            in_array($host, ['maps.google.com', 'maps.app.goo.gl'], true)
            || (in_array($host, ['www.google.com', 'google.com', 'goo.gl'], true) && str_starts_with($path, '/maps'))
        );

        if (! $allowed) {
            throw ValidationException::withMessages([
                'maps_url' => ['Tautan lokasi hanya diperbolehkan dari domain Google Maps (maps.google.com / maps.app.goo.gl).'],
            ]);
        }

        return $url;
    }

    public function updateStore(Store $store, array $data): Store
    {
        $updates = [];

        if (array_key_exists('store_name', $data)) {
            $updates['store_name'] = trim((string) $data['store_name']);
        }
        if (array_key_exists('address', $data)) {
            $updates['address'] = trim((string) $data['address']);
        }
        if (array_key_exists('district', $data)) {
            $updates['district'] = $this->normalizeDistrict((string) $data['district']);
        }
        if (array_key_exists('pickup_hours', $data)) {
            $updates['pickup_hours'] = trim((string) $data['pickup_hours']);
        }
        if (array_key_exists('maps_url', $data)) {
            $updates['maps_url'] = $this->validateMapsUrl($data['maps_url']);
        }

        if ($updates !== []) {
            $store->update($updates);
        }

        return $store->fresh();
    }

    public static function pickupHoursRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_scalar($value)) {
                $fail('Format jam operasional harus berupa teks (contoh: 08:00-19:00 WITA).');

                return;
            }

            $str = trim((string) $value);
            if ($str === '') {
                return;
            }

            if (! preg_match('/^(?:[\pL\s,]+)?(\d{2})[:.](\d{2})\s*[-–]\s*(\d{2})[:.](\d{2})(?:\s*WITA)?$/u', $str, $m)) {
                $fail('Format jam operasional tidak valid (contoh: 08:00-19:00 WITA).');

                return;
            }

            $startH = (int) $m[1];
            $startM = (int) $m[2];
            $endH = (int) $m[3];
            $endM = (int) $m[4];

            if ($startH > 23 || $startM > 59 || $endH > 23 || $endM > 59 || ($endH * 60 + $endM) <= ($startH * 60 + $startM)) {
                $fail('Jam tutup harus lebih akhir daripada jam buka lapak (mis. 08:00-19:00 WITA).');
            }
        };
    }

    public function updateStatus(Store $store, bool $isOpen): Store
    {
        $store->refresh();

        if ($isOpen && $store->admin_suspended) {
            throw new DomainException(
                'STORE_SUSPENDED_BY_ADMIN',
                'Lapak sedang dinonaktifkan sementara oleh Admin karena laporan. Hubungi tim PanganLestari untuk mengaktifkan kembali.',
                403
            );
        }

        $store->update(['is_open' => $isOpen]);

        return $store->fresh();
    }

    public function unsuspendStore(Store $store): Store
    {
        $store->refresh();

        if (! $store->admin_suspended) {
            throw new DomainException(
                'STORE_NOT_SUSPENDED',
                'Lapak ini tidak sedang dalam status penangguhan oleh Admin.',
                409
            );
        }

        $store->update([
            'admin_suspended' => false,
        ]);

        return $store->fresh();
    }

    public function countPendingPickups(Store $store): int
    {
        return Order::where('store_id', $store->id)
            ->where('status', 'ready_pickup')
            ->where('pickup_expires_at', '>', Carbon::now('Asia/Makassar'))
            ->count();
    }

    public function getDashboardSummary(Store $store): array
    {
        $now = Carbon::now('Asia/Makassar');
        $weekStart = $now->copy()->startOfWeek();

        $pendingPickups = $this->countPendingPickups($store);

        $activeProducts = Product::where('store_id', $store->id)
            ->where('status', 'available')
            ->where('stock', '>', 0)
            ->count();

        $savedKgWeek = (float) OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.store_id', $store->id)
            ->where('orders.status', 'completed')
            ->where('orders.verified_at', '>=', $weekStart)
            ->selectRaw('COALESCE(SUM(order_items.quantity * order_items.weight_kg_per_unit), 0) as total_kg')
            ->value('total_kg');

        $completedStats = Order::where('store_id', $store->id)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as completed_count, COALESCE(SUM(total_price), 0) as total_revenue')
            ->first();

        return [
            'pending_pickups' => $pendingPickups,
            'saved_kg_this_week' => round($savedKgWeek, 2),
            'saved_display_this_week' => WeightFormatter::format($savedKgWeek),
            'active_products' => $activeProducts,
            'total_revenue' => (int) ($completedStats->total_revenue ?? 0),
            'completed_count' => (int) ($completedStats->completed_count ?? 0),
        ];
    }
}

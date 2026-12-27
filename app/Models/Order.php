<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Order extends Model
{
    protected $fillable = [
        'buyer_id',
        'store_id',
        'order_code',
        'total_price',
        'status',
        'session_deadline_at',
        'pickup_expires_at',
        'is_extended',
        'payment_method',
        'verified_at',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'integer',
            'session_deadline_at' => 'datetime',
            'pickup_expires_at' => 'datetime',
            'is_extended' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function rating(): HasOne
    {
        return $this->hasOne(StoreRating::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(StoreReport::class);
    }

    public function canExtend(?Carbon $now = null): bool
    {
        if ($this->status !== 'ready_pickup' || $this->is_extended) {
            return false;
        }

        $now ??= Carbon::now('Asia/Makassar');
        $expiresAt = $this->pickup_expires_at->copy()->timezone('Asia/Makassar');
        $sessionDeadline = $this->session_deadline_at->copy()->timezone('Asia/Makassar');

        if ($expiresAt->lessThanOrEqualTo($now)) {
            return false;
        }

        if (! $expiresAt->lessThan($sessionDeadline)) {
            return false;
        }

        $remainingSeconds = $now->diffInSeconds($expiresAt, false);

        return $remainingSeconds > 0 && $remainingSeconds <= 15 * 60;
    }
}

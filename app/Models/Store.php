<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    protected $fillable = [
        'user_id',
        'store_name',
        'address',
        'district',
        'pickup_hours',
        'maps_url',
        'is_open',
        'admin_suspended',
        'average_rating',
        'rating_count',
    ];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'admin_suspended' => 'boolean',
            'average_rating' => 'float',
            'rating_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(StoreRating::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(StoreReport::class);
    }
}

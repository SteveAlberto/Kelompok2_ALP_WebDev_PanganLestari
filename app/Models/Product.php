<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'name',
        'unit',
        'photo_path',
        'photo_2_path',
        'condition_note',
        'description',
        'original_price',
        'discount_price',
        'discount_percent',
        'stock',
        'available_date',
        'pickup_start',
        'pickup_deadline',
        'status',
        'manually_closed',
    ];

    protected function casts(): array
    {
        return [
            'original_price' => 'integer',
            'discount_price' => 'integer',
            'discount_percent' => 'integer',
            'stock' => 'integer',
            'available_date' => 'date',
            'manually_closed' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_categories')
            ->using(ProductCategory::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}

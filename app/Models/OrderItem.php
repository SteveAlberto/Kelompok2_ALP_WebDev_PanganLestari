<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'unit',
        'quantity',
        'original_price_at_order',
        'price_at_order',
        'weight_kg_per_unit',
        'pickup_start',
        'pickup_deadline',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'original_price_at_order' => 'integer',
            'price_at_order' => 'integer',
            'weight_kg_per_unit' => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}

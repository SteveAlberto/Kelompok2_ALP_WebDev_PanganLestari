<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\WeightFormatter;

class ImpactService
{
    public function getBuyerImpact(User $buyer): array
    {
        $stats = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.buyer_id', $buyer->id)
            ->where('orders.status', 'completed')
            ->selectRaw(
                'COALESCE(SUM(order_items.quantity * order_items.weight_kg_per_unit), 0) as saved_kg, ' .
                'COALESCE(SUM(order_items.quantity * (CASE WHEN order_items.original_price_at_order > order_items.price_at_order THEN order_items.original_price_at_order - order_items.price_at_order ELSE 0 END)), 0) as total_savings'
            )
            ->first();

        $completedOrders = Order::where('buyer_id', $buyer->id)
            ->where('status', 'completed')
            ->count();

        $savedKg = round((float) ($stats->saved_kg ?? 0), 2);

        return [
            'saved_kg' => $savedKg,
            'saved_display' => WeightFormatter::format($savedKg),
            'total_savings' => (int) ($stats->total_savings ?? 0),
            'completed_orders' => $completedOrders,
        ];
    }
}

<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    /**
     * Change an order's status. Cancelling puts the items back in stock, and a
     * cancelled order is final so stock is never returned twice.
     */
    public function change(Order $order, string $status): Order
    {
        return DB::transaction(function () use ($order, $status) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === $status) {
                return $order;
            }

            if ($order->status === Order::STATUS_CANCELLED) {
                throw new CheckoutException('Cancelled orders cannot be reopened.', 409);
            }

            if ($status === Order::STATUS_CANCELLED) {
                foreach ($order->items()->whereNotNull('product_id')->get() as $item) {
                    Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => $status]);

            return $order;
        });
    }
}

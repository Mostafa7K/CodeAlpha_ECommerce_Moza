<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Shipping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    /**
     * Turn the user's cart into an order. Runs in one transaction with the
     * product rows locked, so two buyers cannot oversell the same stock.
     * Prices and totals always come from the database, never the browser.
     *
     * @param  array{phone: string, address: string, city: string, notes?: ?string}  $details
     */
    public function placeOrder(User $user, ?Cart $cart, array $details): Order
    {
        return DB::transaction(function () use ($user, $cart, $details) {
            $items = $cart ? $cart->items()->orderBy('id')->get() : collect();

            if ($items->isEmpty()) {
                throw new CheckoutException('Your cart is empty.', 400);
            }

            $products = Product::whereIn('id', $items->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $subtotalCents = 0;

            foreach ($items as $item) {
                $product = $products->get($item->product_id);

                if (! $product || ! $product->is_active) {
                    throw new CheckoutException('One of the candles in your cart is no longer available. Please review your cart.', 404);
                }

                if ($product->stock < $item->quantity) {
                    throw new CheckoutException("Not enough stock for \"{$product->name}\". Only {$product->stock} left.");
                }

                $unitCents = CartService::cents($product->price);
                $lineCents = $unitCents * $item->quantity;
                $subtotalCents += $lineCents;

                $lines[] = [
                    'product' => $product,
                    'quantity' => $item->quantity,
                    'unit_price' => $unitCents / 100,
                    'line_total' => $lineCents / 100,
                ];
            }

            $shippingCents = Shipping::forSubtotalCents($subtotalCents);

            $order = $user->orders()->create([
                'order_number' => $this->newOrderNumber(),
                'customer_name' => $user->name,
                'email' => $user->email,
                'phone' => $details['phone'],
                'address' => $details['address'],
                'city' => $details['city'],
                'notes' => $details['notes'] ?? null,
                'subtotal' => $subtotalCents / 100,
                'shipping' => $shippingCents / 100,
                'total' => ($subtotalCents + $shippingCents) / 100,
                'status' => Order::STATUS_PENDING,
                'payment_method' => Order::PAYMENT_COD,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                $line['product']->decrement('stock', $line['quantity']);
            }

            if ($details['phone'] !== $user->phone) {
                $user->forceFill(['phone' => $details['phone']])->save();
            }

            $cart->items()->delete();

            return $order->load('items');
        });
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'MZ-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}

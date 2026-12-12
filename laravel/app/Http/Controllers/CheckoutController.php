<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutException;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(): View
    {
        return view('checkout');
    }

    public function store(CheckoutRequest $request, CartService $cart, CheckoutService $checkout): JsonResponse
    {
        try {
            $order = $checkout->placeOrder($request->user(), $cart->find(), $request->validated());
        } catch (CheckoutException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'cart' => $cart->summary(),
            ], $e->status);
        }

        return response()->json([
            'message' => 'Order placed successfully.',
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => ucfirst($order->status),
                'subtotal' => (float) $order->subtotal,
                'shipping' => (float) $order->shipping,
                'totalAmount' => (float) $order->total,
                'items' => $order->items->map(fn ($item) => [
                    'productId' => $item->product_id,
                    'name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'price' => (float) $item->unit_price,
                ]),
            ],
        ], 201);
    }
}

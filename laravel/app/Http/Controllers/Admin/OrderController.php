<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\CheckoutException;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        $orders = Order::with('items')->latest()->latest('id')->get();

        return response()->json([
            'statuses' => Order::STATUSES,
            'orders' => $orders->map(fn (Order $order) => $this->payload($order)),
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json(['order' => $this->payload($order->load('items'))]);
    }

    public function update(UpdateOrderStatusRequest $request, Order $order, OrderStatusService $statuses): JsonResponse
    {
        try {
            $order = $statuses->change($order, $request->validated('status'));
        } catch (CheckoutException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json([
            'message' => 'Order status updated.',
            'order' => $this->payload($order->load('items')),
        ]);
    }

    private function payload(Order $order): array
    {
        return [
            'id' => $order->id,
            'orderNumber' => $order->order_number,
            'customerName' => $order->customer_name,
            'customerEmail' => $order->email,
            'phone' => $order->phone,
            'address' => $order->address,
            'city' => $order->city,
            'notes' => $order->notes,
            'subtotal' => (float) $order->subtotal,
            'shipping' => (float) $order->shipping,
            'totalAmount' => (float) $order->total,
            'status' => $order->status,
            'statusLabel' => $order->statusLabel(),
            'paymentMethod' => $order->paymentLabel(),
            'createdAt' => $order->created_at->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'productName' => $item->product_name,
                'quantity' => $item->quantity,
                'price' => (float) $item->unit_price,
            ]),
        ];
    }
}

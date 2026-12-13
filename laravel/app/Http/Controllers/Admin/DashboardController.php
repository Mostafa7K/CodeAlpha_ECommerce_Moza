<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 5;

    public function index(): View
    {
        return view('admin.dashboard');
    }

    public function stats(): JsonResponse
    {
        $notCancelled = fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED);

        $unitsSold = OrderItem::whereHas('order', $notCancelled)
            ->whereNotNull('product_id')
            ->selectRaw('product_id, SUM(quantity) as units')
            ->groupBy('product_id')
            ->pluck('units', 'product_id');

        $topSelling = Product::orderBy('id')->get(['id', 'name', 'image'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'image_url' => $p->image,
                'unitsSold' => (int) ($unitsSold[$p->id] ?? 0),
            ])
            ->sortByDesc('unitsSold')
            ->take(5)
            ->values();

        return response()->json([
            'totalRevenue' => (float) Order::where($notCancelled)->sum('total'),
            'totalOrders' => Order::whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PROCESSING, Order::STATUS_SHIPPED])->count(),
            'pendingOrders' => Order::where('status', Order::STATUS_PENDING)->count(),
            'productCount' => Product::count(),
            'lowStockThreshold' => self::LOW_STOCK_THRESHOLD,
            'lowStock' => Product::where('stock', '<=', self::LOW_STOCK_THRESHOLD)->orderBy('stock')
                ->get(['id', 'name', 'stock'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'stock_quantity' => $p->stock]),
            'topSelling' => $topSelling,
        ]);
    }
}

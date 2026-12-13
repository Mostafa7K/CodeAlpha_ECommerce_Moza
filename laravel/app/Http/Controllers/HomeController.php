<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $products = Product::active()->orderBy('id')->get();

        $candlesSold = (int) OrderItem::whereHas(
            'order',
            fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)
        )->sum('quantity');

        return view('home', [
            'products' => $products,
            'productsJson' => $products->map->toStorefrontArray()->values()->toJson(),
            'candlesSold' => $candlesSold,
        ]);
    }
}

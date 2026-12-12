<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('account.index', [
            'user' => $user,
            'orders' => $user->orders()->with('items')->latest()->latest('id')->get(),
        ]);
    }

    public function showOrder(Request $request, Order $order): View
    {
        // 404 rather than 403 so order numbers of other customers are not confirmed.
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('account.order', ['order' => $order->load('items.product')]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Keeps the old static-site URLs (index.html, cart.html, ...) working while
// the frontend JS still links to them. Removed once every link uses a route.
class LegacyRedirectController extends Controller
{
    private const MAP = [
        'index' => 'home',
        'product' => 'products.legacy',
        'cart' => 'cart.index',
        'checkout' => 'checkout.show',
        'login' => 'login',
        'register' => 'register',
        'admin' => 'admin.dashboard',
    ];

    public function __invoke(Request $request, string $page): RedirectResponse
    {
        abort_unless(isset(self::MAP[$page]), 404);

        $url = route(self::MAP[$page]);
        $query = $request->getQueryString();

        return redirect()->to($query ? "{$url}?{$query}" : $url, 301);
    }
}

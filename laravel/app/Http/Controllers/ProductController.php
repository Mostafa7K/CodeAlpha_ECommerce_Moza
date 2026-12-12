<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        return view('product', [
            'product' => $product,
            'productJson' => json_encode($product->toStorefrontArray()),
        ]);
    }

    // Old links looked like product.html?id=N. Send them to the slug URL.
    public function legacy(Request $request): RedirectResponse
    {
        $id = $request->query('id');
        abort_unless(is_string($id) && ctype_digit($id), 404);

        $product = Product::active()->findOrFail((int) $id);

        return redirect()->route('products.show', $product, 301);
    }
}

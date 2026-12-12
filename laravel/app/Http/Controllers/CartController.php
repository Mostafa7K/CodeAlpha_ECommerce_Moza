<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart)
    {
    }

    public function index(): View
    {
        return view('cart');
    }

    public function show(): JsonResponse
    {
        return $this->respond();
    }

    public function add(AddCartItemRequest $request): JsonResponse
    {
        $product = Product::findOrFail($request->integer('productId'));

        if (! $this->cart->add($product, $request->integer('quantity', 1))) {
            return $this->respond("Sorry, \"{$product->name}\" is out of stock.", 409);
        }

        return $this->respond();
    }

    public function update(UpdateCartItemRequest $request, Product $product): JsonResponse
    {
        $this->cart->update($product, $request->integer('quantity'));

        return $this->respond();
    }

    public function remove(Product $product): JsonResponse
    {
        $this->cart->remove($product);

        return $this->respond();
    }

    public function clear(): JsonResponse
    {
        $this->cart->clear();

        return $this->respond();
    }

    private function respond(?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json(array_filter([
            'message' => $message,
            'cart' => $this->cart->summary(),
        ], fn ($value) => $value !== null), $status);
    }
}

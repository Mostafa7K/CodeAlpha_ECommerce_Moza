<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Support\Shipping;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// The cart lives in the database: one per user, or one per browser session
// for guests (linked through a random token stored in the session).
class CartService
{
    private const SESSION_KEY = 'cart_token';

    public function find(): ?Cart
    {
        if ($user = Auth::user()) {
            return Cart::where('user_id', $user->id)->first();
        }

        $token = session(self::SESSION_KEY);

        return $token ? Cart::where('session_id', $token)->first() : null;
    }

    public function findOrCreate(): Cart
    {
        if ($user = Auth::user()) {
            return Cart::firstOrCreate(['user_id' => $user->id]);
        }

        $token = session(self::SESSION_KEY);
        if (! $token) {
            $token = Str::random(40);
            session([self::SESSION_KEY => $token]);
        }

        return Cart::firstOrCreate(['session_id' => $token]);
    }

    /**
     * Add to the cart, never above what is in stock. Returns false if the
     * product cannot be bought right now.
     */
    public function add(Product $product, int $quantity): bool
    {
        if (! $product->is_active || $product->stock <= 0) {
            return false;
        }

        $cart = $this->findOrCreate();
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
        $item->quantity = min(($item->quantity ?? 0) + $quantity, $product->stock);
        $item->save();

        return true;
    }

    public function update(Product $product, int $quantity): void
    {
        $cart = $this->find();
        if (! $cart) {
            return;
        }

        if ($quantity <= 0) {
            $cart->items()->where('product_id', $product->id)->delete();

            return;
        }

        $cart->items()
            ->where('product_id', $product->id)
            ->update(['quantity' => min($quantity, max($product->stock, 1))]);
    }

    public function remove(Product $product): void
    {
        $this->find()?->items()->where('product_id', $product->id)->delete();
    }

    public function clear(): void
    {
        $this->find()?->items()->delete();
    }

    /**
     * Move a guest's cart into the user's cart after login or registration.
     */
    public function mergeGuestCartInto(User $user): void
    {
        $token = session()->pull(self::SESSION_KEY);
        if (! $token) {
            return;
        }

        $guestCart = Cart::with('items.product')->where('session_id', $token)->first();
        if (! $guestCart) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user) {
            $userCart = Cart::firstOrCreate(['user_id' => $user->id]);

            foreach ($guestCart->items as $guestItem) {
                if (! $guestItem->product) {
                    continue;
                }
                $item = $userCart->items()->firstOrNew(['product_id' => $guestItem->product_id]);
                $item->quantity = min(($item->quantity ?? 0) + $guestItem->quantity, max($guestItem->product->stock, 1));
                $item->save();
            }

            $guestCart->delete();
        });
    }

    /**
     * Cart contents and totals as the storefront JS expects them. All totals
     * are computed here; the browser only displays them.
     */
    public function summary(?Cart $cart = null): array
    {
        $cart ??= $this->find();

        $items = $cart
            ? $cart->items()->with('product')->orderBy('id')->get()
                ->filter(fn ($item) => $item->product && $item->product->is_active)
            : collect();

        $lines = $items->map(fn ($item) => [
            'id' => $item->product->id,
            'name' => $item->product->name,
            'price' => (float) $item->product->price,
            'image_url' => $item->product->image,
            'url' => route('products.show', $item->product),
            'stock_quantity' => $item->product->stock,
            'quantity' => $item->quantity,
        ])->values();

        $subtotalCents = $items->sum(fn ($item) => self::cents($item->product->price) * $item->quantity);
        $shippingCents = Shipping::forSubtotalCents($subtotalCents);

        return [
            'items' => $lines,
            'count' => $items->sum('quantity'),
            'subtotal' => $subtotalCents / 100,
            'shipping' => $shippingCents / 100,
            'total' => ($subtotalCents + $shippingCents) / 100,
            'free_shipping_remaining' => $shippingCents > 0
                ? max(Shipping::freeThresholdCents() - $subtotalCents, 0) / 100
                : 0,
        ];
    }

    public static function cents(string|float|int $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}

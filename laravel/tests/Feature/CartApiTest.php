<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_update_and_remove_items(): void
    {
        $product = Product::factory()->create(['price' => 20, 'stock' => 10]);

        $this->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('cart.count', 2)
            ->assertJsonPath('cart.items.0.url', route('products.show', $product));

        $this->putJson("/api/cart/items/{$product->id}", ['quantity' => 3])
            ->assertOk()->assertJsonPath('cart.count', 3);

        $this->deleteJson("/api/cart/items/{$product->id}")
            ->assertOk()->assertJsonPath('cart.count', 0);
    }

    public function test_totals_and_shipping_are_computed_on_the_server(): void
    {
        $product = Product::factory()->create(['price' => 24.99, 'stock' => 10]);

        $this->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 1])
            ->assertJsonPath('cart.subtotal', 24.99)
            ->assertJsonPath('cart.shipping', 5.99)
            ->assertJsonPath('cart.total', 30.98)
            ->assertJsonPath('cart.free_shipping_remaining', 25.01);

        $this->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 1])
            ->assertJsonPath('cart.subtotal', 49.98)
            ->assertJsonPath('cart.shipping', 5.99);

        $this->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 1])
            ->assertJsonPath('cart.subtotal', 74.97)
            ->assertJsonPath('cart.shipping', 0)
            ->assertJsonPath('cart.total', 74.97);
    }

    public function test_quantity_is_capped_at_stock_and_out_of_stock_is_refused(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $soldOut = Product::factory()->outOfStock()->create();

        $this->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 10])
            ->assertJsonPath('cart.items.0.quantity', 3);

        $this->postJson('/api/cart/items', ['productId' => $soldOut->id])
            ->assertStatus(409);

        $this->postJson('/api/cart/items', ['productId' => 9999])->assertStatus(422);
    }

    public function test_guest_cart_merges_into_user_cart_on_login(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $user = User::factory()->create(['email' => 'm@example.com', 'password' => 'secret12']);
        Cart::create(['user_id' => $user->id])->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 2]);
        $this->postJson('/api/auth/login', ['email' => 'm@example.com', 'password' => 'secret12'])->assertOk();

        $this->getJson('/api/cart')->assertJsonPath('cart.items.0.quantity', 3);
        $this->assertSame(1, Cart::count());
    }

    public function test_inactive_products_are_hidden_from_the_cart(): void
    {
        $product = Product::factory()->create();
        $this->postJson('/api/cart/items', ['productId' => $product->id]);
        $product->update(['is_active' => false]);

        $this->getJson('/api/cart')->assertJsonPath('cart.count', 0);
    }
}

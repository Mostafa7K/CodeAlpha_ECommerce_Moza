<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lists_active_products_from_the_database(): void
    {
        $shown = Product::factory()->create(['name' => 'Cedar Glow', 'price' => 19.5]);
        Product::factory()->inactive()->create(['name' => 'Hidden Candle']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Cedar Glow')
            ->assertSee('$19.50')
            ->assertSee(route('products.show', $shown), false)
            ->assertDontSee('Hidden Candle');
    }

    public function test_home_shows_empty_state_without_products(): void
    {
        $this->get('/')->assertOk()->assertSee('No candles available right now');
    }

    public function test_hero_stats_count_candles_sold_excluding_cancelled_orders(): void
    {
        $product = Product::factory()->create();
        $this->makeOrder($product, 3, Order::STATUS_DELIVERED);
        $this->makeOrder($product, 10, Order::STATUS_CANCELLED);

        $this->get('/')->assertSee('3+ candles already lit');
    }

    public function test_product_page_renders_by_slug(): void
    {
        $product = Product::factory()->create(['name' => 'Sea Salt', 'slug' => 'sea-salt', 'stock' => 4]);

        $this->get('/products/sea-salt')
            ->assertOk()
            ->assertSee('<title>Sea Salt — Moza</title>', false)
            ->assertSee('Only 4 left in stock')
            ->assertSee('4 units');
    }

    public function test_inactive_or_missing_product_returns_404(): void
    {
        Product::factory()->inactive()->create(['slug' => 'retired']);

        $this->get('/products/retired')->assertNotFound();
        $this->get('/products/does-not-exist')->assertNotFound();
    }

    public function test_out_of_stock_product_disables_add_to_cart(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $this->get(route('products.show', $product))
            ->assertSee('Out of Stock')
            ->assertSee('disabled', false);
    }

    public function test_old_product_links_redirect_to_slug_url(): void
    {
        $product = Product::factory()->create(['slug' => 'amber-wood']);

        $this->get("/product.html?id={$product->id}")->assertRedirect("/product?id={$product->id}");
        $this->get("/product?id={$product->id}")->assertRedirect('/products/amber-wood');
        $this->get('/product?id=abc')->assertNotFound();
    }

    private function makeOrder(Product $product, int $quantity, string $status): void
    {
        $order = Order::create([
            'order_number' => 'MZ-'.uniqid(),
            'customer_name' => 'Test',
            'email' => 'test@example.com',
            'phone' => '123',
            'address' => 'Street 1',
            'city' => 'Beirut',
            'subtotal' => 10,
            'shipping' => 0,
            'total' => 10,
            'status' => $status,
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => $quantity,
            'line_total' => $product->price * $quantity,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private array $details = ['phone' => '+961 70 123 456', 'address' => 'Hamra Street 12', 'city' => 'Beirut'];

    public function test_guests_cannot_place_orders(): void
    {
        $this->postJson('/api/orders', $this->details)->assertUnauthorized();
    }

    public function test_order_uses_server_prices_charges_shipping_and_decrements_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Lavender', 'price' => 24.99, 'stock' => 5]);

        $this->actingAs($user)->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 1]);

        $response = $this->actingAs($user)->postJson('/api/orders', $this->details + ['price' => 0.01, 'total' => 0.01])
            ->assertCreated()
            ->assertJsonPath('order.totalAmount', 30.98)
            ->assertJsonPath('order.shipping', 5.99)
            ->assertJsonPath('order.status', 'Pending');

        $order = Order::with('items')->first();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('24.99', $order->subtotal);
        $this->assertSame('5.99', $order->shipping);
        $this->assertSame('30.98', $order->total);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('Hamra Street 12', $order->address);
        $this->assertSame('Lavender', $order->items->first()->product_name);
        $this->assertSame($order->order_number, $response->json('order.order_number'));
        $this->assertSame(4, $product->fresh()->stock);

        $this->actingAs($user)->getJson('/api/cart')->assertJsonPath('cart.count', 0);
    }

    public function test_free_shipping_at_threshold(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 25, 'stock' => 5]);
        $this->actingAs($user)->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 2]);

        $this->actingAs($user)->postJson('/api/orders', $this->details)
            ->assertCreated()->assertJsonPath('order.shipping', 0)->assertJsonPath('order.totalAmount', 50);
    }

    public function test_order_fails_without_changes_when_stock_ran_out(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Cedar', 'stock' => 5]);
        $this->actingAs($user)->postJson('/api/cart/items', ['productId' => $product->id, 'quantity' => 4]);
        $product->update(['stock' => 2]);

        $this->actingAs($user)->postJson('/api/orders', $this->details)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Not enough stock for "Cedar". Only 2 left.');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_empty_cart_and_missing_details_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/orders', $this->details)->assertStatus(400);

        $this->actingAs($user)->postJson('/api/orders', ['city' => 'Beirut'])
            ->assertStatus(422)->assertJsonPath('message', 'Please enter a phone number so we can reach you about delivery.');
    }
}

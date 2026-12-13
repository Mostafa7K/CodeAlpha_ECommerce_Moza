<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        config(['services.cloudinary.url' => null]);
    }

    public function test_only_admins_reach_the_dashboard_and_admin_api(): void
    {
        $customer = User::factory()->create();

        $this->get('/admin')->assertRedirect('/login?redirect=%2Fadmin');
        $this->actingAs($customer)->get('/admin')->assertRedirect('/');
        $this->actingAs($customer)->getJson('/api/admin/orders')->assertForbidden();
        $this->actingAs($customer)->postJson('/api/admin/products', [])->assertForbidden();

        $this->actingAs($this->admin)->get('/admin')->assertOk();
        $this->actingAs($this->admin)->getJson('/api/admin/orders')->assertOk();
    }

    public function test_admin_creates_product_with_image_stored_in_database(): void
    {
        $response = $this->actingAs($this->admin)->post('/api/admin/products', [
            'name' => 'Rose Garden',
            'description' => 'Fresh roses.',
            'price' => '18.50',
            'stock_quantity' => '12',
            'burn_time' => '35-40 hours',
            'image' => UploadedFile::fake()->image('rose.png', 600, 600),
        ], ['Accept' => 'application/json'])->assertCreated();

        $product = Product::firstWhere('slug', 'rose-garden');
        $this->assertSame('18.50', $product->price);
        $this->assertSame(12, $product->stock);
        $this->assertStringStartsWith('/media/products/', $product->image);
        $response->assertJsonPath('product.url', route('products.show', $product));

        // Served back as a resized WebP that browsers may cache.
        $image = $this->get($product->image)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
        $image->assertCookieMissing(config('session.cookie'));
        $this->assertSame([600, 600], array_slice(getimagesizefromstring($image->getContent()), 0, 2));
    }

    public function test_edit_fails_when_an_attached_image_never_arrived(): void
    {
        $product = Product::factory()->create(['image' => '/assets/x.svg']);

        $this->actingAs($this->admin)->post("/api/admin/products/{$product->id}", [
            '_method' => 'PUT', 'name' => 'Same', 'description' => 'x', 'price' => 10,
            'stock_quantity' => 1, 'burn_time' => '1h', 'image_attached' => '1',
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'The image did not arrive. Please try a smaller photo.');

        $this->assertSame('/assets/x.svg', $product->refresh()->image);
    }

    public function test_large_images_are_scaled_down_and_old_image_removed_on_replace(): void
    {
        $this->actingAs($this->admin)->post('/api/admin/products', [
            'name' => 'Big Photo', 'description' => 'x', 'price' => 10, 'stock_quantity' => 1, 'burn_time' => '1h',
            'image' => UploadedFile::fake()->image('big.jpg', 3000, 2000),
        ], ['Accept' => 'application/json'])->assertCreated();

        $product = Product::firstWhere('name', 'Big Photo');
        $first = $product->image;
        $size = getimagesizefromstring($this->get($first)->getContent());
        $this->assertSame([1200, 800], [$size[0], $size[1]]);

        $this->actingAs($this->admin)->post("/api/admin/products/{$product->id}", [
            '_method' => 'PUT', 'name' => 'Big Photo', 'description' => 'x', 'price' => 10,
            'stock_quantity' => 1, 'burn_time' => '1h',
            'image' => UploadedFile::fake()->image('new.png', 100, 100),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->get($first)->assertNotFound();
        $this->get($product->refresh()->image)->assertOk();
        $this->assertSame(1, ProductImage::count());

        $this->actingAs($this->admin)->deleteJson("/api/admin/products/{$product->id}")->assertOk();
        $this->assertSame(0, ProductImage::count());
    }

    public function test_create_requires_a_valid_image_and_fields(): void
    {
        $this->actingAs($this->admin)->postJson('/api/admin/products', [
            'name' => 'No Image', 'description' => 'x', 'price' => 10, 'stock_quantity' => 1, 'burn_time' => '1h',
        ])->assertStatus(422)->assertJsonPath('message', 'A product image is required.');

        $this->actingAs($this->admin)->post('/api/admin/products', [
            'name' => 'Bad', 'description' => 'x', 'price' => 10, 'stock_quantity' => 1, 'burn_time' => '1h',
            'image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
        ], ['Accept' => 'application/json'])->assertStatus(422)
            ->assertJsonPath('message', 'Unsupported file type. Please use a JPG, PNG, or WEBP image.');

        $this->actingAs($this->admin)->postJson('/api/admin/products', [
            'name' => 'Neg', 'description' => 'x', 'price' => -1, 'stock_quantity' => 1, 'burn_time' => '1h',
        ])->assertStatus(422);
    }

    public function test_admin_updates_product_via_method_spoofing_keeping_slug_and_image(): void
    {
        $product = Product::factory()->create(['name' => 'Old Name', 'slug' => 'old-name', 'image' => '/assets/x.svg']);

        $this->actingAs($this->admin)->post("/api/admin/products/{$product->id}", [
            '_method' => 'PUT',
            'name' => 'New Name',
            'description' => 'Updated',
            'price' => '30',
            'stock_quantity' => '7',
            'burn_time' => '50 hours',
        ], ['Accept' => 'application/json'])->assertOk();

        $product->refresh();
        $this->assertSame('New Name', $product->name);
        $this->assertSame('old-name', $product->slug);
        $this->assertSame('/assets/x.svg', $product->image);
        $this->assertSame(7, $product->stock);
    }

    public function test_cloudinary_upload_when_configured(): void
    {
        config(['services.cloudinary.url' => 'cloudinary://key123:secret456@democloud']);
        Http::fake(['api.cloudinary.com/*' => Http::response(['secure_url' => 'https://res.cloudinary.com/democloud/image/upload/v1/moza/products/a.png'])]);

        $this->actingAs($this->admin)->post('/api/admin/products', [
            'name' => 'Cloud Candle', 'description' => 'x', 'price' => 10, 'stock_quantity' => 1, 'burn_time' => '1h',
            'image' => UploadedFile::fake()->image('a.png'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame('https://res.cloudinary.com/democloud/image/upload/v1/moza/products/a.png', Product::firstWhere('name', 'Cloud Candle')->image);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/v1_1/democloud/image/upload'));
    }

    public function test_deleting_a_product_keeps_order_history(): void
    {
        $product = Product::factory()->create(['name' => 'Retired']);
        $order = $this->order(Order::STATUS_DELIVERED, $product, 2);

        $this->actingAs($this->admin)->deleteJson("/api/admin/products/{$product->id}")->assertOk();

        $this->assertModelMissing($product);
        $this->assertSame('Retired', $order->items()->first()->product_name);
    }

    public function test_order_status_update_and_cancel_restocks_once(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $order = $this->order(Order::STATUS_PENDING, $product, 2);

        $this->actingAs($this->admin)->putJson("/api/admin/orders/{$order->id}", ['status' => 'shipped'])
            ->assertOk()->assertJsonPath('order.status', 'shipped');

        $this->actingAs($this->admin)->putJson("/api/admin/orders/{$order->id}", ['status' => 'flying'])
            ->assertStatus(422);

        $this->actingAs($this->admin)->putJson("/api/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertOk();
        $this->assertSame(5, $product->fresh()->stock);

        $this->actingAs($this->admin)->putJson("/api/admin/orders/{$order->id}", ['status' => 'pending'])
            ->assertStatus(409)->assertJsonPath('message', 'Cancelled orders cannot be reopened.');
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_stats_exclude_cancelled_orders(): void
    {
        $product = Product::factory()->create(['name' => 'Bestseller', 'stock' => 2]);
        $this->order(Order::STATUS_PENDING, $product, 3, 40);
        $this->order(Order::STATUS_DELIVERED, $product, 1, 10);
        $this->order(Order::STATUS_CANCELLED, $product, 9, 99);

        $this->actingAs($this->admin)->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonPath('totalRevenue', 50)
            ->assertJsonPath('totalOrders', 1)
            ->assertJsonPath('pendingOrders', 1)
            ->assertJsonPath('lowStock.0.name', 'Bestseller')
            ->assertJsonPath('topSelling.0.unitsSold', 4);
    }

    private function order(string $status, Product $product, int $quantity, float $total = 20): Order
    {
        $order = Order::create([
            'order_number' => 'MZ-'.uniqid(),
            'customer_name' => 'Buyer', 'email' => 'b@example.com', 'phone' => '123456',
            'address' => 'Street 1', 'city' => 'Beirut',
            'subtotal' => $total, 'shipping' => 0, 'total' => $total, 'status' => $status,
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name,
            'unit_price' => $product->price, 'quantity' => $quantity, 'line_total' => $total,
        ]);

        return $order;
    }
}

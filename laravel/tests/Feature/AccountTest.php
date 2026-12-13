<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login_with_a_redirect_back(): void
    {
        $this->get('/account')->assertRedirect('/login?redirect=%2Faccount');
    }

    public function test_account_lists_only_the_users_own_orders(): void
    {
        $user = User::factory()->create(['name' => 'Lina Haddad']);
        $other = User::factory()->create();
        $mine = $this->orderFor($user, 'MZ-MINE1', Order::STATUS_SHIPPED);
        $this->orderFor($other, 'MZ-OTHER', Order::STATUS_PENDING);

        $this->actingAs($user)->get('/account')
            ->assertOk()
            ->assertSee('Lina Haddad')
            ->assertSee('#MZ-MINE1')
            ->assertSee('Shipped')
            ->assertSee('2 × Lavender Calm')
            ->assertSee(route('account.orders.show', $mine), false)
            ->assertDontSee('MZ-OTHER');
    }

    public function test_empty_history_shows_empty_state(): void
    {
        $this->actingAs(User::factory()->create())->get('/account')->assertSee('No orders yet');
    }

    public function test_order_details_show_snapshot_address_and_totals(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user, 'MZ-DETAIL', Order::STATUS_PENDING);

        $this->actingAs($user)->get('/account/orders/MZ-DETAIL')
            ->assertOk()
            ->assertSee('Order #MZ-DETAIL')
            ->assertSee('Lavender Calm')
            ->assertSee('Hamra Street 12, Beirut')
            ->assertSee('$5.99')
            ->assertSee('$55.97')
            ->assertSee('Cash on delivery');
    }

    public function test_customers_cannot_open_someone_elses_order(): void
    {
        $owner = User::factory()->create();
        $this->orderFor($owner, 'MZ-PRIVATE', Order::STATUS_PENDING);

        $this->actingAs(User::factory()->create())->get('/account/orders/MZ-PRIVATE')->assertNotFound();
    }

    private function orderFor(User $user, string $number, string $status): Order
    {
        $order = $user->orders()->create([
            'order_number' => $number,
            'customer_name' => $user->name,
            'email' => $user->email,
            'phone' => '+961 70 000 000',
            'address' => 'Hamra Street 12',
            'city' => 'Beirut',
            'subtotal' => 49.98,
            'shipping' => 5.99,
            'total' => 55.97,
            'status' => $status,
        ]);

        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Lavender Calm',
            'unit_price' => 24.99,
            'quantity' => 2,
            'line_total' => 49.98,
        ]);

        return $order;
    }
}

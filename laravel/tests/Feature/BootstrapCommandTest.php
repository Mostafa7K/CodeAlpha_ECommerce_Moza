<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_admin_and_starter_products_on_an_empty_database(): void
    {
        config(['moza.admin.email' => 'Owner@Example.com', 'moza.admin.password' => 'first-secret']);

        $this->artisan('moza:bootstrap')->assertSuccessful();

        $admin = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue(Hash::check('first-secret', $admin->password));
        $this->assertSame(3, Product::count());
    }

    public function test_rerun_syncs_admin_password_and_leaves_products_alone(): void
    {
        config(['moza.admin.email' => 'owner@example.com', 'moza.admin.password' => 'first-secret']);
        $this->artisan('moza:bootstrap')->assertSuccessful();

        Product::where('slug', 'lavender-calm')->update(['stock' => 2]);
        config(['moza.admin.password' => 'rotated-secret']);
        $this->artisan('moza:bootstrap')->assertSuccessful();

        $this->assertSame(1, User::where('email', 'owner@example.com')->count());
        $this->assertTrue(Hash::check('rotated-secret', User::where('email', 'owner@example.com')->value('password')));
        $this->assertSame(2, Product::where('slug', 'lavender-calm')->value('stock'));
        $this->assertSame(3, Product::count());
    }

    public function test_it_skips_the_admin_without_a_password(): void
    {
        config(['moza.admin.password' => null]);

        $this->artisan('moza:bootstrap')->assertSuccessful();

        $this->assertSame(0, User::count());
        $this->assertSame(3, Product::count());
    }
}

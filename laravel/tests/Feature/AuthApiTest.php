<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_a_customer_and_logs_in(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'Jane@Example.com',
            'password' => 'secret12',
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('user.role', 'customer');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'role' => 'customer']);
        $this->assertNotSame('secret12', User::first()->password);
    }

    public function test_register_validation_messages_match_the_frontend(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/auth/register', ['name' => 'J', 'email' => 'x@example.com', 'password' => 'secret12'])
            ->assertStatus(422)->assertJsonPath('message', 'Name must be at least 2 characters long.');

        $this->postJson('/api/auth/register', ['name' => 'Jane', 'email' => 'taken@example.com', 'password' => 'secret12'])
            ->assertStatus(422)->assertJsonPath('message', 'An account with this email already exists.');

        $this->postJson('/api/auth/register', ['name' => 'Jane', 'email' => 'new@example.com', 'password' => '123'])
            ->assertStatus(422)->assertJsonPath('message', 'Password must be at least 6 characters long.');
    }

    public function test_login_me_and_logout(): void
    {
        User::factory()->create(['email' => 'sam@example.com', 'password' => 'secret12']);

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('user', null);

        $this->postJson('/api/auth/login', ['email' => 'sam@example.com', 'password' => 'wrong'])
            ->assertUnauthorized()->assertJsonPath('message', 'Invalid email or password.');

        $this->postJson('/api/auth/login', ['email' => 'SAM@example.com', 'password' => 'secret12'])
            ->assertOk()->assertJsonPath('user.email', 'sam@example.com');

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('user.role', 'customer');

        $this->postJson('/api/auth/logout')->assertOk();
        $this->assertGuest();
    }

    public function test_state_changing_requests_need_a_csrf_token(): void
    {
        // CSRF checks are skipped while running unit tests; pretend to be production.
        $this->app['env'] = 'production';

        $response = $this->call('POST', '/api/auth/login', ['email' => 'a@b.c', 'password' => 'x'], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $this->assertSame(419, $response->getStatusCode());
    }
}

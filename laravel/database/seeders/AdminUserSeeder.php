<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('moza.admin');
        $password = $config['password'];

        if (blank($password)) {
            if (! app()->environment('local', 'testing')) {
                throw new RuntimeException('Set MOZA_ADMIN_PASSWORD before seeding the admin account outside local.');
            }
            $password = 'password';
        }

        $admin = User::firstOrNew(['email' => strtolower($config['email'])]);
        $admin->fill(['name' => $config['name'], 'password' => $password]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        // Demo customer, local and testing only.
        if (app()->environment('local', 'testing')) {
            User::firstOrCreate(
                ['email' => 'customer@mozacandles.com'],
                ['name' => 'Test Customer', 'password' => 'password'],
            );
        }
    }
}

<?php

use App\Models\Product;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run by docker/entrypoint.sh on every deploy, so a fresh database works
// without shell access (Render's free plan has no shell). Safe to repeat:
// the admin account is created or its password synced to MOZA_ADMIN_PASSWORD,
// and the three starter candles are added only when there are no products.
Artisan::command('moza:bootstrap', function () {
    if (filled(config('moza.admin.password'))) {
        $this->call('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true]);
        $this->info('Admin account ready: '.config('moza.admin.email'));
    } else {
        $this->warn('MOZA_ADMIN_PASSWORD is not set; admin account not created.');
    }

    if (Product::query()->doesntExist()) {
        $this->call('db:seed', ['--class' => ProductSeeder::class, '--force' => true]);
        $this->info('Starter products added.');
    }
})->purpose('Create the admin account and starter products if missing');

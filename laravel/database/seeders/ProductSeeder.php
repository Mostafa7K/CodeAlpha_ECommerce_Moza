<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

// The three candles from the original backend/db/seed.sql. Images are the
// SVGs served from public/assets.
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Lavender Calm',
                'slug' => 'lavender-calm',
                'description' => 'A soothing blend of French lavender and chamomile, hand-poured into a reusable amber glass jar. Perfect for unwinding after a long day and creating a peaceful bedtime ritual.',
                'price' => 24.99,
                'stock' => 35,
                'image' => '/assets/lavender-calm.svg',
                'burn_time' => '45-50 hours',
            ],
            [
                'name' => 'Vanilla Sunset',
                'slug' => 'vanilla-sunset',
                'description' => 'Warm Madagascan vanilla bean layered with hints of toasted caramel and sandalwood. A cozy, comforting scent that fills any room with golden-hour warmth.',
                'price' => 22.99,
                'stock' => 40,
                'image' => '/assets/vanilla-sunset.svg',
                'burn_time' => '40-45 hours',
            ],
            [
                'name' => 'Cinnamon Spice',
                'slug' => 'cinnamon-spice',
                'description' => 'A bold, warming fusion of Ceylon cinnamon, clove, and orange zest. Hand-poured with natural soy wax for a clean burn that brings the comfort of home all year round.',
                'price' => 23.99,
                'stock' => 28,
                'image' => '/assets/cinnamon-spice.svg',
                'burn_time' => '45-50 hours',
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['slug' => $product['slug']], $product);
        }
    }
}

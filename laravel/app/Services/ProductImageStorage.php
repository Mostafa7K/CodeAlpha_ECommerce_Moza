<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

// Stores product images on Cloudinary when CLOUDINARY_URL is configured
// (production, since Render's disk is wiped on deploy), otherwise on the
// local public disk. Returns the URL saved in products.image.
class ProductImageStorage
{
    public function store(UploadedFile $file): string
    {
        $cloudinary = config('services.cloudinary.url');

        return $cloudinary ? $this->storeOnCloudinary($file, $cloudinary) : $this->storeLocally($file);
    }

    /**
     * Remove a locally stored image. Seeded images in /assets and Cloudinary
     * images are left alone.
     */
    public function delete(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/products/')) {
            Storage::disk('public')->delete(Str::after($url, '/storage/'));
        }
    }

    private function storeLocally(UploadedFile $file): string
    {
        $path = $file->storeAs('products', Str::uuid().'.'.$file->extension(), 'public');

        return '/storage/'.$path;
    }

    private function storeOnCloudinary(UploadedFile $file, string $url): string
    {
        $parts = parse_url($url);
        $apiKey = $parts['user'] ?? null;
        $apiSecret = isset($parts['pass']) ? urldecode($parts['pass']) : null;
        $cloud = $parts['host'] ?? null;

        if (! $apiKey || ! $apiSecret || ! $cloud) {
            throw new RuntimeException('CLOUDINARY_URL must look like cloudinary://<key>:<secret>@<cloud>.');
        }

        // Signed upload: parameters sorted by name, joined, then the secret appended.
        $params = [
            'folder' => config('services.cloudinary.folder'),
            'timestamp' => time(),
            'transformation' => 'c_limit,w_1200,h_1200/q_auto,f_auto',
        ];
        ksort($params);
        $toSign = collect($params)->map(fn ($v, $k) => "{$k}={$v}")->implode('&');

        $response = Http::timeout(30)
            ->attach('file', $file->getContent(), $file->getClientOriginalName())
            ->post("https://api.cloudinary.com/v1_1/{$cloud}/image/upload", $params + [
                'api_key' => $apiKey,
                'signature' => sha1($toSign.$apiSecret),
            ]);

        if (! $response->successful() || ! $response->json('secure_url')) {
            throw new RuntimeException('Image upload failed: '.$response->json('error.message', 'unknown error'));
        }

        return $response->json('secure_url');
    }
}

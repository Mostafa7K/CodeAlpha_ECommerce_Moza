<?php

namespace App\Services;

use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

// Stores product images on Cloudinary when CLOUDINARY_URL is configured,
// otherwise in the product_images table (Render's disk is wiped on every
// deploy, so the local disk is not an option). Returns the URL saved in
// products.image.
class ProductImageStorage
{
    public function store(UploadedFile $file): string
    {
        $cloudinary = config('services.cloudinary.url');

        return $cloudinary ? $this->storeOnCloudinary($file, $cloudinary) : $this->storeInDatabase($file);
    }

    /**
     * Remove an image stored in the database. Seeded images in /assets and
     * Cloudinary images are left alone.
     */
    public function delete(?string $url): void
    {
        $prefix = '/media/products/';

        if ($url && str_starts_with($url, $prefix)) {
            ProductImage::whereKey(substr($url, strlen($prefix)))->delete();
        }
    }

    private function storeInDatabase(UploadedFile $file): string
    {
        [$data, $mime] = $this->shrink($file);
        $image = ProductImage::create(['mime' => $mime, 'data' => $data]);

        return '/media/products/'.$image->id;
    }

    /**
     * Scale photos down to at most 1200 px and re-encode as WebP, so a 5 MB
     * phone photo becomes roughly 100-300 KB in the database. Falls back to
     * the original bytes when GD cannot read the file.
     *
     * @return array{0: string, 1: string} bytes and MIME type
     */
    private function shrink(UploadedFile $file): array
    {
        $original = [$file->getContent(), $file->getMimeType() ?: 'image/jpeg'];

        if (! function_exists('imagewebp')) {
            return $original;
        }

        $source = @imagecreatefromstring($original[0]);
        if ($source === false) {
            return $original;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, 1200 / max($width, $height));

        if ($scale < 1) {
            $resized = imagescale($source, (int) round($width * $scale), (int) round($height * $scale));
            if ($resized !== false) {
                imagedestroy($source);
                $source = $resized;
            }
        }

        $source = $this->applyExifOrientation($source, $file);

        imagepalettetotruecolor($source);
        imagealphablending($source, false);
        imagesavealpha($source, true);

        ob_start();
        imagewebp($source, null, 82);
        $webp = ob_get_clean();
        imagedestroy($source);

        return $webp ? [$webp, 'image/webp'] : $original;
    }

    /** Phone photos store rotation in EXIF; WebP drops it, so rotate the pixels. */
    private function applyExifOrientation(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $angle = match ((int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            return $image;
        }
        imagedestroy($image);

        return $rotated;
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

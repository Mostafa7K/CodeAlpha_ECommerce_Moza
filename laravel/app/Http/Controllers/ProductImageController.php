<?php

namespace App\Http\Controllers;

use App\Models\ProductImage;
use Illuminate\Http\Response;

class ProductImageController extends Controller
{
    // Images never change under the same id (a new upload gets a new id),
    // so browsers may cache them for a year.
    public function show(string $id): Response
    {
        $image = ProductImage::findOrFail($id);

        return response($image->data, 200, [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Services\ProductImageStorage;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class ProductController extends Controller
{
    public function __construct(private readonly ProductImageStorage $images)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'products' => Product::orderBy('id')->get()->map->toStorefrontArray(),
        ]);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        try {
            $image = $this->images->store($request->file('image'));
        } catch (RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'The image could not be uploaded. Please try again.'], 502);
        }

        $product = Product::create($this->attributes($request) + ['image' => $image]);

        return response()->json([
            'message' => 'Product created successfully.',
            'product' => $product->toStorefrontArray(),
        ], 201);
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $attributes = $this->attributes($request);
        $oldImage = null;

        if ($request->hasFile('image')) {
            try {
                $attributes['image'] = $this->images->store($request->file('image'));
            } catch (RuntimeException $e) {
                report($e);

                return response()->json(['message' => 'The image could not be uploaded. Please try again.'], 502);
            }
            $oldImage = $product->image;
        }

        // Keep the slug stable on rename so existing links keep working.
        $product->update($attributes);
        $this->images->delete($oldImage);

        return response()->json([
            'message' => 'Product updated successfully.',
            'product' => $product->toStorefrontArray(),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        // Past orders keep the product's name and price (order_items snapshot),
        // so deleting is safe; carts holding it are cleared by the FK.
        $image = $product->image;
        $product->delete();
        $this->images->delete($image);

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    private function attributes(ProductRequest $request): array
    {
        return [
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'price' => $request->validated('price'),
            'stock' => (int) $request->validated('stock_quantity'),
            'burn_time' => $request->validated('burn_time'),
        ];
    }
}

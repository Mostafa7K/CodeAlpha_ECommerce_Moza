<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ApiFormRequest;

// Used for both create (POST) and update (PUT via _method). The field names
// match the admin form: stock_quantity maps to products.stock.
class ProductRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'description', 'burn_time'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post') && ! $this->route('product');

        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999.99', 'decimal:0,2'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'burn_time' => ['required', 'string', 'max:50'],
            'image' => [$creating ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'A product image is required.',
            'image.mimes' => 'Unsupported file type. Please use a JPG, PNG, or WEBP image.',
            'image.max' => 'The image must be 5 MB or smaller.',
            'price.decimal' => 'Price can have at most 2 decimal places.',
        ];
    }
}

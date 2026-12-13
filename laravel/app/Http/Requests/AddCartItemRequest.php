<?php

namespace App\Http\Requests;

class AddCartItemRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'productId' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'productId.exists' => 'That candle could not be found.',
        ];
    }
}

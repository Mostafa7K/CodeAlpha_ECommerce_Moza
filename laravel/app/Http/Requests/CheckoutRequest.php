<?php

namespace App\Http\Requests;

class CheckoutRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'min:6', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Please enter a phone number so we can reach you about delivery.',
            'phone.min' => 'Please enter a valid phone number.',
            'phone.regex' => 'Please enter a valid phone number.',
            'address.required' => 'Please enter your delivery address.',
            'address.min' => 'Please enter your full delivery address.',
            'city.required' => 'Please enter your city.',
        ];
    }
}

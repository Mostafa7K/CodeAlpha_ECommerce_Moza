<?php

namespace App\Http\Requests;

class RegisterRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name, email and password are all required.',
            'email.required' => 'Name, email and password are all required.',
            'password.required' => 'Name, email and password are all required.',
            'name.min' => 'Name must be at least 2 characters long.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'An account with this email already exists.',
            'password.min' => 'Password must be at least 6 characters long.',
        ];
    }
}

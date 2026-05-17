<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'accounts' => ['required', 'array', 'min:1'],
            'accounts.*.email' => ['nullable', 'string', 'max:255'],
            'accounts.*.password' => ['nullable', 'string', 'max:255'],
            'accounts.*.link' => ['nullable', 'string', 'max:2048'],
            'accounts.*.profile' => ['nullable', 'string', 'max:255'],
            'accounts.*.pin_code' => ['nullable', 'string', 'max:255'],
        ];
    }
}

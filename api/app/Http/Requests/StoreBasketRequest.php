<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBasketRequest extends FormRequest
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
            'price_id' => ['required', 'exists:prices,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }
}

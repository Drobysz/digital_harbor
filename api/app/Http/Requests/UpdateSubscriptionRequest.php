<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubscriptionRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:255'],
            'service_id' => ['sometimes', 'exists:services,id'],
            'VPN' => ['sometimes', 'string', 'max:255'],
            'account_type' => ['sometimes', 'string', 'max:255'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'service_id' => ['required', 'exists:services,id'],
            'VPN' => ['required', 'string', 'max:255'],
            'account_type' => ['required', 'string', 'max:255'],
        ];
    }
}

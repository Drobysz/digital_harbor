<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequest extends FormRequest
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
            'description' => ['required', 'string'],
            'tag' => ['required', 'string', 'max:255'],
            'logo' => ['required', 'image', 'max:10240'],
            'illustrations' => ['sometimes', 'array'],
            'illustrations.*' => ['image', 'max:10240'],
        ];
    }
}

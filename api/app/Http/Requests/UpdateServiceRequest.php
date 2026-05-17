<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceRequest extends FormRequest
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
            'description' => ['sometimes', 'string'],
            'tag' => ['sometimes', 'string', 'max:255'],
            'logo' => ['sometimes', 'image', 'max:10240'],
            'illustrations' => ['sometimes', 'array'],
            'illustrations.*' => ['image', 'max:10240'],
        ];
    }
}

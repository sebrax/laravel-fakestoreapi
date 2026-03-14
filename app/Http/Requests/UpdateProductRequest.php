<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'    => ['sometimes', 'string', 'min:3'],
            'price'    => ['sometimes', 'numeric', 'gt:0'],
            'category' => ['sometimes', 'string', 'min:1'],
        ];
    }
}

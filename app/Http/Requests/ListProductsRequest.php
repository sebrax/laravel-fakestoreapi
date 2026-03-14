<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price_min'      => ['sometimes', 'numeric', 'min:0'],
            'price_max'      => ['sometimes', 'numeric', 'min:0', 'gte:price_min'],
            'category'       => ['sometimes', 'string'],
            'search'         => ['sometimes', 'string', 'min:1'],
            'rating_min'     => ['sometimes', 'numeric', 'between:0,5'],
            'sort_by'        => ['sometimes', 'string', 'in:price,title,rating'],
            'sort_direction' => ['sometimes', 'string', 'in:asc,desc'],
            'per_page'       => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}

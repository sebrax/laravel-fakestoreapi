<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    private const TAX_RATE = 10;
    private const TAX_RATE_FLOAT = 1 + self::TAX_RATE / 100;

    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'external_id'    => $this->external_id,
            'title'          => $this->title,
            'price'          => (float) $this->price,
            'price_with_tax' => round((float) $this->price * self::TAX_RATE_FLOAT, 2),
            'description'    => $this->description,
            'category'       => $this->category,
            'image'          => $this->image,
            'rating_rate'    => (float) $this->rating_rate,
            'rating_count'   => $this->rating_count,
            'created_at'     => $this->created_at,
            'updated_at'     => $this->updated_at,
        ];
    }
}

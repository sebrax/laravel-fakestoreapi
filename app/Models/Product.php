<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'external_id',
        'title',
        'price',
        'description',
        'category',
        'image',
        'rating_rate',
        'rating_count',
    ];

    public static $updateable = ['title', 'price', 'category'];

    protected function casts(): array
    {
        return [
            'external_id'  => 'integer',
            'price'        => 'decimal:2',
            'rating_rate'  => 'decimal:2',
            'rating_count' => 'integer',
        ];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ProductLog::class);
    }
}

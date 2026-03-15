<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'external_id'  => $this->faker->unique()->numberBetween(1, 999999),
            'title'        => $this->faker->sentence(3),
            'price'        => $this->faker->randomFloat(2, 1, 500),
            'description'  => $this->faker->paragraph(),
            'category'     => $this->faker->randomElement(['electronics', 'jewelery', "men's clothing", "women's clothing"]),
            'image'        => $this->faker->imageUrl(),
            'rating_rate'  => $this->faker->randomFloat(2, 0, 5),
            'rating_count' => $this->faker->numberBetween(1, 500),
        ];
    }
}

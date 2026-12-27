<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $nameId = 'Tas Rotan '.fake()->unique()->words(2, true);

        return [
            'category_id' => Category::factory(),
            'slug' => Str::slug($nameId).'-'.fake()->unique()->numberBetween(100, 999),
            'name_id' => $nameId,
            'name_en' => 'Rattan Bag '.fake()->words(2, true),
            'description_id' => fake()->paragraph(2),
            'description_en' => fake()->paragraph(2),
            'cultural_narrative_id' => fake()->paragraph(3),
            'cultural_narrative_en' => fake()->paragraph(3),
            'price' => fake()->numberBetween(150, 350) * 1000,
            'stock' => fake()->numberBetween(1, 25),
            'stock_updated_at' => now(),
            'is_active' => true,
            'is_favorite' => false,
            'favorite_order' => null,
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class ListingFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'subcategory_id' => Subcategory::factory(),
            'name' => fake()->name(),
            'url' => fake()->url(),
            'owner_email' => fake()->word(),
            'current_bid' => fake()->randomFloat(2, 0, 99999999.99),
            'total_melted' => fake()->randomFloat(2, 0, 99999999.99),
            'click_count' => fake()->randomNumber(),
        ];
    }
}

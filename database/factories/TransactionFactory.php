<?php

namespace Database\Factories;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'type' => fake()->word(),
            'amount' => fake()->randomFloat(2, 0, 99999999.99),
            'payer_email' => fake()->word(),
            'stripe_payment_id' => fake()->word(),
            'status' => fake()->word(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\PartConsumption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PartConsumption>
 */
class PartConsumptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'quantity' => 1,
            'date' => now()->toDateString(),
            'note' => fake()->sentence(),
        ];
    }
}

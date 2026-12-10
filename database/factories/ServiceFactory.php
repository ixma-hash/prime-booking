<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word().' '.fake()->randomElement(['cut', 'fade', 'beard', 'color']),
            'description' => fake()->sentence(),
            'duration' => fake()->randomElement([20, 30, 45, 60]),
            'price' => fake()->randomFloat(2, 100, 600),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}

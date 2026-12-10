<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barber>
 */
class BarberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->barber(),
            'bio' => fake()->sentence(),
            'specialty' => fake()->randomElement(['Fade', 'Clásico', 'Barba', 'Color']),
            'avatar_color' => '#0a0a0a',
            'is_active' => true,
            'slot_interval' => 15,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

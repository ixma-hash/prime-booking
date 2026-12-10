<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'barber_id' => Barber::factory(),
            'weekday' => 1,
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'is_active' => true,
        ];
    }
}

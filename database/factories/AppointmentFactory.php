<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(2)->setTime(10, 0);

        return [
            'code' => 'PB-'.Str::upper(Str::random(8)),
            'client_id' => User::factory(),
            'barber_id' => Barber::factory(),
            'service_id' => Service::factory(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(30),
            'price' => 250,
            'status' => Appointment::STATUS_CONFIRMED,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => Appointment::STATUS_PENDING]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => Appointment::STATUS_COMPLETED, 'completed_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => Appointment::STATUS_CANCELLED, 'cancelled_at' => now()]);
    }
}

<?php

namespace Tests;

use App\Models\Barber;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @return array{0: Barber, 1: Service, 2: string}
     */
    protected function makeBarber(
        array $serviceAttributes = [],
        ?string $date = null,
        string $start = '09:00:00',
        string $end = '18:00:00',
    ): array {
        $date = $date ?? now()->addDay()->toDateString();

        $barber = Barber::factory()->create();
        $service = Service::factory()->create(array_merge([
            'duration' => 30,
            'price' => 300,
            'is_active' => true,
        ], $serviceAttributes));

        $barber->services()->attach($service->id);

        Schedule::create([
            'barber_id' => $barber->id,
            'weekday' => Carbon::parse($date)->dayOfWeek,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => true,
        ]);

        return [$barber, $service, $date];
    }

    protected function makeAdmin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function makeClient(): User
    {
        return User::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    protected function bookingPayload(Barber $barber, Service $service, string $date, string $time): array
    {
        return [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => $time,
            'guest_name' => 'Cliente Invitado',
            'guest_email' => 'invitado@example.test',
            'guest_phone' => '+52 555 111 2222',
        ];
    }
}

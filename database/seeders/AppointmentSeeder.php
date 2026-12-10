<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class AppointmentSeeder extends Seeder
{
    public function run(): void
    {
        $barbers = Barber::query()->orderBy('id')->take(3)->get();
        $services = Service::query()->orderBy('sort_order')->get();
        $clients = User::query()->where('role', User::ROLE_CLIENT)->get();

        if ($barbers->isEmpty() || $services->isEmpty() || $clients->isEmpty()) {
            return;
        }

        $definitions = [
            ['day_offset' => -7, 'time' => '10:00', 'status' => Appointment::STATUS_COMPLETED, 'barber' => 0, 'service' => 0, 'client' => 0],
            ['day_offset' => -5, 'time' => '12:30', 'status' => Appointment::STATUS_COMPLETED, 'barber' => 1, 'service' => 1, 'client' => 1],
            ['day_offset' => -2, 'time' => '16:00', 'status' => Appointment::STATUS_COMPLETED, 'barber' => 2, 'service' => 2, 'client' => 0],
            ['day_offset' => 1, 'time' => '10:00', 'status' => Appointment::STATUS_CONFIRMED, 'barber' => 0, 'service' => 0, 'client' => 0],
            ['day_offset' => 1, 'time' => '11:30', 'status' => Appointment::STATUS_PENDING, 'barber' => 1, 'service' => 1, 'client' => 1],
            ['day_offset' => 2, 'time' => '15:30', 'status' => Appointment::STATUS_CONFIRMED, 'barber' => 2, 'service' => 3, 'client' => 0],
        ];

        foreach ($definitions as $index => $def) {
            $barber = $barbers->get($def['barber'] % $barbers->count());
            $service = $services->get($def['service'] % $services->count());
            $client = $clients->get($def['client'] % $clients->count());

            $start = now()->addDays($def['day_offset'])->setTimeFromTimeString($def['time']);

            Appointment::query()->updateOrCreate(
                ['code' => 'PB-DEMO'.($index + 1)],
                [
                    'client_id' => $client->id,
                    'barber_id' => $barber->id,
                    'service_id' => $service->id,
                    'guest_name' => $client->name,
                    'guest_email' => $client->email,
                    'guest_phone' => $client->phone,
                    'starts_at' => $start,
                    'ends_at' => $start->copy()->addMinutes($service->duration),
                    'price' => $service->price,
                    'income_amount' => $def['status'] === Appointment::STATUS_COMPLETED ? $service->price : null,
                    'income_recorded_at' => $def['status'] === Appointment::STATUS_COMPLETED ? $start->copy()->addMinutes($service->duration) : null,
                    'status' => $def['status'],
                    'completed_at' => $def['status'] === Appointment::STATUS_COMPLETED ? $start->copy()->addMinutes($service->duration) : null,
                ]
            );
        }
    }
}

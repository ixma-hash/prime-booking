<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BarberSeeder extends Seeder
{
    public function run(): void
    {
        $services = Service::query()->pluck('id')->all();

        $barbers = [
            ['name' => 'Carlos Méndez', 'email' => 'carlos@primebooking.test', 'specialty' => 'Fade & Clásico', 'bio' => 'Más de 10 años de experiencia en cortes modernos.', 'avatar_color' => '#0a0a0a'],
            ['name' => 'Luis Ortega', 'email' => 'luis@primebooking.test', 'specialty' => 'Barba & Navaja', 'bio' => 'Especialista en afeitado tradicional y diseño de barba.', 'avatar_color' => '#3f3f46'],
            ['name' => 'Andrés Ríos', 'email' => 'andres@primebooking.test', 'specialty' => 'Color & Estilo', 'bio' => 'Coloración profesional y asesoría de imagen.', 'avatar_color' => '#52525b'],
        ];

        foreach ($barbers as $data) {
            DB::transaction(function () use ($data, $services) {
                $user = User::query()->updateOrCreate(
                    ['email' => $data['email']],
                    [
                        'name' => $data['name'],
                        'role' => User::ROLE_BARBER,
                        'is_active' => true,
                        'avatar_color' => $data['avatar_color'],
                        'password' => 'password',
                    ]
                );

                $barber = Barber::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'bio' => $data['bio'],
                        'specialty' => $data['specialty'],
                        'avatar_color' => $data['avatar_color'],
                        'is_active' => true,
                        'slot_interval' => 15,
                    ]
                );

                $barber->services()->sync($services);

                for ($weekday = 1; $weekday <= 6; $weekday++) {
                    foreach ([['09:00:00', '14:00:00'], ['15:00:00', '19:00:00']] as [$start, $end]) {
                        Schedule::query()->updateOrCreate(
                            ['barber_id' => $barber->id, 'weekday' => $weekday, 'start_time' => $start],
                            ['end_time' => $end, 'is_active' => true]
                        );
                    }
                }
            });
        }
    }
}

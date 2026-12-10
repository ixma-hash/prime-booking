<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('No uses DatabaseSeeder en producción; ejecuta ProductionDatabaseSeeder para evitar usuarios de demostración.');
        }

        User::query()->updateOrCreate(
            ['email' => 'admin@primebooking.test'],
            [
                'name' => 'Administrador',
                'phone' => '+52 555 000 0000',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'password' => '12341234',
            ]
        );

        $this->call([
            SettingsSeeder::class,
            ServiceSeeder::class,
            BarberSeeder::class,
            ClientSeeder::class,
            AppointmentSeeder::class,
        ]);
    }
}

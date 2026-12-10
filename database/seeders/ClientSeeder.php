<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'cliente@primebooking.test'],
            [
                'name' => 'María González',
                'phone' => '+52 555 123 4567',
                'role' => User::ROLE_CLIENT,
                'is_active' => true,
                'password' => 'password',
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'juan@primebooking.test'],
            [
                'name' => 'Juan Pérez',
                'phone' => '+52 555 987 6543',
                'role' => User::ROLE_CLIENT,
                'is_active' => true,
                'password' => 'password',
            ]
        );
    }
}

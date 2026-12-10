<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class ProductionDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) config('services.vercel.initial_admin_name'));
        $email = trim((string) config('services.vercel.initial_admin_email'));
        $password = (string) config('services.vercel.initial_admin_password');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 16) {
            throw new InvalidArgumentException('Define INITIAL_ADMIN_NAME, un INITIAL_ADMIN_EMAIL válido y un INITIAL_ADMIN_PASSWORD de al menos 16 caracteres.');
        }

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser && ! $existingUser->isAdmin()) {
            throw new InvalidArgumentException('El correo INITIAL_ADMIN_EMAIL ya pertenece a un usuario que no es administrador.');
        }

        if (! $existingUser) {
            User::query()->create([
                'name' => $name,
                'email' => $email,
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'password' => $password,
            ]);
        }

        $this->call([
            SettingsSeeder::class,
            ServiceSeeder::class,
        ]);
    }
}

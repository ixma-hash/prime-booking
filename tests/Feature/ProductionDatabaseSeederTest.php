<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionDatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeder_creates_only_a_configured_admin_and_base_services(): void
    {
        config([
            'services.vercel.initial_admin_name' => 'Prime Owner',
            'services.vercel.initial_admin_email' => 'owner@example.com',
            'services.vercel.initial_admin_password' => 'a-strong-password-longer-than-16',
        ]);

        $this->seed(\Database\Seeders\ProductionDatabaseSeeder::class);

        $admin = User::query()->where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue(Hash::check('a-strong-password-longer-than-16', $admin->password));
        $this->assertSame(6, Service::count());
        $this->assertSame(0, Barber::count());
        $this->assertSame(0, Appointment::count());
        $this->assertSame(1, User::count());
    }

    public function test_production_seeder_does_not_reset_an_existing_admin_password(): void
    {
        config([
            'services.vercel.initial_admin_name' => 'Prime Owner',
            'services.vercel.initial_admin_email' => 'owner@example.com',
            'services.vercel.initial_admin_password' => 'first-strong-password-123',
        ]);
        $this->seed(\Database\Seeders\ProductionDatabaseSeeder::class);

        config(['services.vercel.initial_admin_password' => 'another-strong-password-456']);
        $this->seed(\Database\Seeders\ProductionDatabaseSeeder::class);

        $admin = User::query()->where('email', 'owner@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('first-strong-password-123', $admin->password));
        $this->assertFalse(Hash::check('another-strong-password-456', $admin->password));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_service(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/admin/servicios', [
            'name' => 'Corte Premium',
            'description' => 'Corte con lavado',
            'duration' => 45,
            'price' => 350,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $this->assertDatabaseHas('services', [
            'name' => 'Corte Premium',
            'duration' => 45,
            'price' => 350,
        ]);
    }

    public function test_admin_can_update_a_service(): void
    {
        $admin = $this->makeAdmin();
        $service = Service::factory()->create(['name' => 'Corte Básico', 'price' => 100]);

        $this->actingAs($admin)->patch("/admin/servicios/{$service->id}", [
            'name' => 'Corte Básico',
            'duration' => $service->duration,
            'price' => 150,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->assertSame(150.0, (float) $service->fresh()->price);
    }

    public function test_deleting_a_service_with_appointments_deactivates_it(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();
        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));

        $this->actingAs($admin)->delete("/admin/servicios/{$service->id}");

        $this->assertDatabaseHas('services', ['id' => $service->id, 'is_active' => false]);
    }

    public function test_admin_can_create_a_barber_with_default_schedules(): void
    {
        $admin = $this->makeAdmin();
        $service = Service::factory()->create();

        $this->actingAs($admin)->post('/admin/barberos', [
            'name' => 'Nuevo Barbero',
            'email' => 'nuevo-barbero@example.test',
            'phone' => '+52 555 000 1111',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'bio' => 'Especialista en fades',
            'specialty' => 'Fade',
            'is_active' => true,
            'slot_interval' => 15,
            'service_ids' => [$service->id],
        ]);

        $user = User::where('email', 'nuevo-barbero@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_BARBER, $user->role);

        $barber = Barber::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(6, Schedule::where('barber_id', $barber->id)->count());
        $this->assertTrue($barber->services()->where('services.id', $service->id)->exists());
    }

    public function test_updating_a_barber_without_password_keeps_the_old_one(): void
    {
        $admin = $this->makeAdmin();
        [$barber] = $this->makeBarber();
        $barber->user->update(['password' => 'password']);

        $this->actingAs($admin)->patch("/admin/barberos/{$barber->id}", [
            'name' => 'Nombre Editado',
            'email' => $barber->user->email,
            'is_active' => true,
            'service_ids' => [],
        ]);

        $this->assertSame('Nombre Editado', $barber->user->fresh()->name);
        $this->assertTrue(Hash::check('password', $barber->user->fresh()->password));
    }

    public function test_deleting_a_barber_without_appointments_removes_the_user(): void
    {
        $admin = $this->makeAdmin();
        [$barber] = $this->makeBarber();
        $userId = $barber->user_id;

        $this->actingAs($admin)->delete("/admin/barberos/{$barber->id}");

        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_deleting_a_barber_with_appointments_deactivates_them(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();
        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));

        $this->actingAs($admin)->delete("/admin/barberos/{$barber->id}");

        $this->assertDatabaseHas('barbers', ['id' => $barber->id, 'is_active' => false]);
        $this->assertDatabaseHas('users', ['id' => $barber->user_id, 'is_active' => false]);
    }

    public function test_admin_can_create_an_appointment_for_a_guest(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();

        $this->actingAs($admin)->post('/admin/citas', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '13:00',
            'guest_name' => 'Cliente Mostrador',
            'guest_phone' => '+52 555 123 4567',
            'whatsapp_reminder_opt_in' => true,
        ]);

        $appointment = Appointment::firstOrFail();
        $this->assertSame('Cliente Mostrador', $appointment->guest_name);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->status);
        $this->assertSame($admin->id, $appointment->created_by);
        $this->assertNotNull($appointment->whatsapp_reminder_opt_in_at);
    }

    public function test_admin_can_update_appointment_status_to_completed(): void
    {
        $admin = $this->makeAdmin();
        $appointment = Appointment::factory()->create(['status' => Appointment::STATUS_CONFIRMED]);

        $this->actingAs($admin)->patch("/admin/citas/{$appointment->id}/estado", [
            'status' => Appointment::STATUS_COMPLETED,
        ]);

        $appointment->refresh();
        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->status);
        $this->assertNotNull($appointment->completed_at);
    }

    public function test_admin_can_reschedule_an_appointment(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();

        $this->actingAs($admin)->post('/admin/citas', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
            'guest_name' => 'Cliente',
        ]);

        $appointment = Appointment::firstOrFail();

        $this->actingAs($admin)->patch("/admin/citas/{$appointment->id}/reagendar", [
            'date' => $date,
            'time' => '11:00',
        ]);

        $this->assertSame('11:00', $appointment->fresh()->starts_at->format('H:i'));
    }

    public function test_rescheduling_into_an_occupied_slot_fails(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();

        foreach (['10:00', '12:00'] as $time) {
            $this->actingAs($admin)->post('/admin/citas', [
                'service_id' => $service->id,
                'barber_id' => $barber->id,
                'date' => $date,
                'time' => $time,
                'guest_name' => "Cliente {$time}",
            ]);
        }

        $first = Appointment::orderBy('id')->firstOrFail();

        $this->actingAs($admin)->patch("/admin/citas/{$first->id}/reagendar", [
            'date' => $date,
            'time' => '12:00',
        ])->assertSessionHasErrors('starts_at');

        $this->assertSame('10:00', $first->fresh()->starts_at->format('H:i'));
    }

    public function test_calendar_page_exposes_booking_data(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service] = $this->makeBarber();

        $this->actingAs($admin)
            ->get('/admin/calendario')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Calendar')
                ->has('services', 1)
                ->has('clients')
                ->has('barbers', 1)
                ->where('barbers.0.service_ids', [$service->id])
                ->where('filters.view', 'day'));
    }

    public function test_calendar_keeps_inactive_barbers_with_existing_appointments_visible(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();

        $this->actingAs($admin)->post('/admin/citas', $this->bookingPayload($barber, $service, $date, '10:00'));
        $barber->update(['is_active' => false]);

        $this->actingAs($admin)
            ->get("/admin/calendario?view=day&date={$date}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.view', 'day')
                ->has('barbers', 1)
                ->where('barbers.0.id', $barber->id));
    }

    public function test_admin_can_update_client_contact_details_and_status(): void
    {
        $admin = $this->makeAdmin();
        $client = $this->makeClient();

        $this->actingAs($admin)->patch("/admin/clientes/{$client->id}", [
            'name' => 'Cliente actualizado',
            'email' => 'actualizado@example.test',
            'phone' => '+52 555 123 4567',
            'is_active' => false,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $client->id,
            'name' => 'Cliente actualizado',
            'email' => 'actualizado@example.test',
            'phone' => '+52 555 123 4567',
            'role' => User::ROLE_CLIENT,
            'is_active' => false,
        ]);
    }

    public function test_admin_cannot_change_client_to_an_existing_email(): void
    {
        $admin = $this->makeAdmin();
        $client = $this->makeClient();
        $anotherClient = $this->makeClient();

        $this->actingAs($admin)->patch("/admin/clientes/{$client->id}", [
            'name' => $client->name,
            'email' => $anotherClient->email,
            'phone' => $client->phone,
            'is_active' => true,
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_deactivates_clients_with_appointments_to_preserve_history(): void
    {
        $admin = $this->makeAdmin();
        $client = $this->makeClient();
        $appointment = Appointment::factory()->create(['client_id' => $client->id]);

        $this->actingAs($admin)->delete("/admin/clientes/{$client->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $client->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'client_id' => $client->id,
        ]);
    }

    public function test_admin_can_delete_client_without_appointments(): void
    {
        $admin = $this->makeAdmin();
        $client = $this->makeClient();

        $this->actingAs($admin)->delete("/admin/clientes/{$client->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $client->id]);
    }

    public function test_admin_can_update_settings(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/admin/configuracion', [
            'business_name' => 'Barbería Test',
            'business_tagline' => 'Cortes finos',
            'business_address' => 'Calle 1',
            'business_phone' => '+52 555 000 0000',
            'whatsapp_number' => '+5215550000000',
            'booking_lead_minutes' => 30,
            'auto_confirm' => false,
            'max_days_ahead' => 30,
        ]);

        $this->assertDatabaseHas('settings', ['key' => 'business_name', 'value' => 'Barbería Test']);
        $this->assertSame('30', Setting::get('booking_lead_minutes'));
        $this->assertSame('0', Setting::get('auto_confirm'));
    }
}

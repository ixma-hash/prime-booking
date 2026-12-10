<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppointmentCompletionAndIncomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));
    }

    public function test_finished_confirmed_appointments_are_completed_automatically(): void
    {
        $finished = Appointment::factory()->create([
            'status' => Appointment::STATUS_CONFIRMED,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->subMinutes(30),
        ]);

        $future = Appointment::factory()->create([
            'status' => Appointment::STATUS_CONFIRMED,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);

        $pending = Appointment::factory()->pending()->create([
            'starts_at' => now()->subHour(),
            'ends_at' => now()->subMinutes(30),
        ]);

        $this->artisan('appointments:complete-finished')->assertSuccessful();

        $finished->refresh();
        $this->assertSame(Appointment::STATUS_COMPLETED, $finished->status);
        $this->assertNotNull($finished->completed_at);

        $this->assertSame(Appointment::STATUS_CONFIRMED, $future->fresh()->status);
        $this->assertSame(Appointment::STATUS_PENDING, $pending->fresh()->status);
    }

    public function test_automatic_completion_can_be_disabled(): void
    {
        Setting::set('auto_complete', '0');

        $appointment = Appointment::factory()->create([
            'status' => Appointment::STATUS_CONFIRMED,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->subMinutes(30),
        ]);

        $this->artisan('appointments:complete-finished')->assertSuccessful();

        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
    }

    public function test_completed_appointment_income_is_not_counted_until_registered(): void
    {
        $admin = $this->makeAdmin();

        Appointment::factory()->completed()->create([
            'price' => 300,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($admin)
            ->get('/admin/ingresos?'.http_build_query([
                'date_from' => now()->subDay()->toDateString(),
                'date_to' => now()->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Income')
                ->where('summary.total', fn ($value) => (float) $value === 0.0)
                ->where('summary.pending_count', 1)
                ->where('summary.pending_total', fn ($value) => (float) $value === 300.0)
                ->has('pendingIncome', 1));
    }

    public function test_admin_can_register_income_for_a_completed_appointment(): void
    {
        $admin = $this->makeAdmin();

        $appointment = Appointment::factory()->completed()->create([
            'price' => 300,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($admin)
            ->patch("/admin/citas/{$appointment->id}/ingreso", ['income_amount' => 275])
            ->assertSessionHasNoErrors();

        $appointment->refresh();
        $this->assertSame(275.0, (float) $appointment->income_amount);
        $this->assertNotNull($appointment->income_recorded_at);
        $this->assertSame($admin->id, $appointment->income_recorded_by);

        $this->actingAs($admin)
            ->get('/admin/ingresos?'.http_build_query([
                'date_from' => now()->subDay()->toDateString(),
                'date_to' => now()->addDay()->toDateString(),
            ]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', fn ($value) => (float) $value === 275.0)
                ->where('summary.pending_count', 0));
    }

    public function test_barber_can_register_income_for_their_own_completed_appointment(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $appointment = Appointment::factory()->completed()->create([
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'price' => 300,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($barber->user)
            ->patch("/barbero/citas/{$appointment->id}/ingreso", ['income_amount' => 250])
            ->assertSessionHasNoErrors();

        $appointment->refresh();
        $this->assertSame(250.0, (float) $appointment->income_amount);
        $this->assertSame($barber->user_id, $appointment->income_recorded_by);
    }

    public function test_barber_cannot_register_income_for_another_barbers_appointment(): void
    {
        [$barber] = $this->makeBarber();
        [$otherBarber, $otherService] = $this->makeBarber();

        $appointment = Appointment::factory()->completed()->create([
            'barber_id' => $otherBarber->id,
            'service_id' => $otherService->id,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($barber->user)
            ->patch("/barbero/citas/{$appointment->id}/ingreso", ['income_amount' => 100])
            ->assertForbidden();

        $this->assertNull($appointment->fresh()->income_recorded_at);
    }

    public function test_income_cannot_be_registered_before_the_appointment_is_completed(): void
    {
        $admin = $this->makeAdmin();

        $appointment = Appointment::factory()->create([
            'status' => Appointment::STATUS_CONFIRMED,
            'price' => 300,
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addMinutes(90),
        ]);

        $this->actingAs($admin)
            ->patch("/admin/citas/{$appointment->id}/ingreso", ['income_amount' => 300])
            ->assertSessionHasErrors('income_amount');

        $this->assertNull($appointment->fresh()->income_recorded_at);
    }

    public function test_moving_a_completed_appointment_to_another_status_clears_the_income(): void
    {
        $admin = $this->makeAdmin();

        $appointment = Appointment::factory()->completed()->create([
            'price' => 300,
            'income_amount' => 275,
            'income_recorded_at' => now(),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($admin)
            ->patch("/admin/citas/{$appointment->id}/estado", ['status' => Appointment::STATUS_CANCELLED])
            ->assertSessionHasNoErrors();

        $appointment->refresh();
        $this->assertNull($appointment->income_amount);
        $this->assertNull($appointment->income_recorded_at);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BarberAndChangeRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_barber_can_update_status_of_own_appointment(): void
    {
        [$barber, $service, $date] = $this->makeBarber();
        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));
        $appointment = Appointment::firstOrFail();

        $this->actingAs($barber->user)->patch("/barbero/citas/{$appointment->id}/estado", [
            'status' => Appointment::STATUS_COMPLETED,
        ]);

        $appointment->refresh();
        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->status);
        $this->assertNotNull($appointment->completed_at);
    }

    public function test_barber_cannot_update_another_barbers_appointment(): void
    {
        [$barber] = $this->makeBarber();
        [$otherBarber, $otherService, $date] = $this->makeBarber();
        $this->post('/reservar', $this->bookingPayload($otherBarber, $otherService, $date, '10:00'));
        $appointment = Appointment::firstOrFail();

        $this->actingAs($barber->user)->patch("/barbero/citas/{$appointment->id}/estado", [
            'status' => Appointment::STATUS_CANCELLED,
        ])->assertForbidden();
    }

    public function test_barber_agenda_defaults_to_weekly_calendar(): void
    {
        [$barber] = $this->makeBarber();

        $this->actingAs($barber->user)
            ->get('/barbero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Barber/Calendar')
                ->where('filters.view', 'week')
                ->has('appointments'));
    }

    public function test_barber_week_calendar_only_contains_their_appointments_in_range(): void
    {
        [$barber, $service, $date] = $this->makeBarber();
        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));

        $this->actingAs($barber->user)
            ->get("/barbero?view=week&date={$date}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Barber/Calendar')
                ->where('filters.view', 'week')
                ->has('appointments', 1)
                ->where('appointments.0.starts_at', fn ($value) => str_starts_with($value, $date)));
    }

    public function test_barber_can_add_a_schedule_block(): void
    {
        [$barber, , $date] = $this->makeBarber();

        $this->actingAs($barber->user)->post('/barbero/horarios', [
            'weekday' => Carbon::parse($date)->dayOfWeek,
            'start_time' => '18:00',
            'end_time' => '20:00',
        ]);

        $this->assertDatabaseHas('schedules', [
            'barber_id' => $barber->id,
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
        ]);
    }

    public function test_overlapping_schedule_block_is_rejected(): void
    {
        [$barber, , $date] = $this->makeBarber();

        $this->actingAs($barber->user)->post('/barbero/horarios', [
            'weekday' => Carbon::parse($date)->dayOfWeek,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ])->assertSessionHasErrors('start_time');
    }

    public function test_barber_can_register_time_off(): void
    {
        [$barber, , $date] = $this->makeBarber();

        $this->actingAs($barber->user)->post('/barbero/descansos', [
            'date' => $date,
            'start_time' => '15:00',
            'end_time' => '16:00',
            'reason' => 'Doctor',
        ]);

        $this->assertDatabaseHas('barber_time_offs', [
            'barber_id' => $barber->id,
            'reason' => 'Doctor',
        ]);
    }

    public function test_client_can_cancel_own_appointment(): void
    {
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);

        $appointment = Appointment::firstOrFail();

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cancelar");

        $appointment->refresh();
        $this->assertSame(Appointment::STATUS_CANCELLED, $appointment->status);
        $this->assertNotNull($appointment->cancelled_at);
    }

    public function test_client_cannot_cancel_someone_elses_appointment(): void
    {
        $owner = $this->makeClient();
        $intruder = $this->makeClient();
        $appointment = Appointment::factory()->create(['client_id' => $owner->id]);

        $this->actingAs($intruder)->post("/mi-cuenta/citas/{$appointment->id}/cancelar")->assertForbidden();
    }

    public function test_client_can_request_a_reschedule(): void
    {
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);

        $appointment = Appointment::firstOrFail();

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'requested_date' => $date,
            'requested_time' => '11:00',
            'reason' => 'Tengo un compromiso',
        ]);

        $request = AppointmentChangeRequest::firstOrFail();
        $this->assertSame(AppointmentChangeRequest::TYPE_RESCHEDULE, $request->type);
        $this->assertSame(AppointmentChangeRequest::STATUS_PENDING, $request->status);
        $this->assertSame('11:00', $request->requested_starts_at->format('H:i'));
    }

    public function test_client_cannot_request_a_reschedule_beyond_the_configured_advance_period(): void
    {
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);
        $appointment = Appointment::firstOrFail();
        Setting::set('max_days_ahead', '7');

        $tooFarDate = Carbon::parse($date)->addDays(8)->toDateString();
        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'requested_date' => $tooFarDate,
            'requested_time' => '11:00',
            'reason' => 'Cambio de planes',
        ])->assertSessionHasErrors('requested_date');

        $this->assertDatabaseCount('appointment_change_requests', 0);
    }

    public function test_client_cannot_submit_a_new_time_without_a_date(): void
    {
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);
        $appointment = Appointment::firstOrFail();

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'requested_time' => '11:00',
            'reason' => 'Cambio de planes',
        ])->assertSessionHasErrors('requested_time');

        $this->assertDatabaseCount('appointment_change_requests', 0);
    }

    public function test_admin_approving_reschedule_moves_the_appointment(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);
        $appointment = Appointment::firstOrFail();
        $appointment->forceFill(['reminded_at' => now()->subDay()])->save();

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'requested_date' => $date,
            'requested_time' => '11:00',
            'reason' => 'Cambio de planes',
        ]);
        $request = AppointmentChangeRequest::firstOrFail();

        $this->actingAs($admin)->patch("/admin/solicitudes/{$request->id}", [
            'status' => 'approved',
        ]);

        $this->assertSame('11:00', $appointment->fresh()->starts_at->format('H:i'));
        $this->assertNull($appointment->fresh()->reminded_at);
        $request->refresh();
        $this->assertSame(AppointmentChangeRequest::STATUS_APPROVED, $request->status);
        $this->assertSame($admin->id, $request->resolved_by);
    }

    public function test_admin_can_approve_reschedule_to_a_future_weekly_slot(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);
        $appointment = Appointment::firstOrFail();
        $requestedDate = Carbon::parse($date)->addWeek()->toDateString();

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'requested_date' => $requestedDate,
            'requested_time' => '10:00',
            'reason' => 'Necesito cambiar la fecha',
        ])->assertSessionHasNoErrors();

        $request = AppointmentChangeRequest::firstOrFail();
        $this->actingAs($admin)->patch("/admin/solicitudes/{$request->id}", [
            'status' => 'approved',
        ])->assertSessionHasNoErrors();

        $this->assertSame($requestedDate, $appointment->fresh()->starts_at->toDateString());
        $this->assertSame(AppointmentChangeRequest::STATUS_APPROVED, $request->fresh()->status);
    }

    public function test_admin_can_approve_reschedule_that_keeps_the_appointment_in_its_current_slot(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);
        $appointment = Appointment::firstOrFail();

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'requested_date' => $date,
            'requested_time' => '10:00',
            'reason' => 'Confirmo este horario',
        ]);
        $request = AppointmentChangeRequest::firstOrFail();

        $this->actingAs($admin)->patch("/admin/solicitudes/{$request->id}", [
            'status' => 'approved',
        ])->assertSessionHasNoErrors();

        $this->assertSame(AppointmentChangeRequest::STATUS_APPROVED, $request->fresh()->status);
        $this->assertSame('10:00', $appointment->fresh()->starts_at->format('H:i'));
    }

    public function test_approving_reschedule_without_a_configured_barber_schedule_returns_a_clear_error(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);
        $appointment = Appointment::firstOrFail();
        $requestedDate = Carbon::parse($date)->addDay();
        $weekday = $requestedDate->dayOfWeek;

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'requested_date' => $requestedDate->toDateString(),
            'requested_time' => '10:00',
            'reason' => 'Necesito cambiar la fecha',
        ]);
        $request = AppointmentChangeRequest::firstOrFail();

        $barber->schedules()->where('weekday', $weekday)->delete();

        $this->actingAs($admin)->patch("/admin/solicitudes/{$request->id}", [
            'status' => 'approved',
        ])
            ->assertSessionHasErrors([
                'starts_at' => 'El barbero no tiene un horario laboral configurado para ese día. Configura su disponibilidad antes de aprobar el cambio.',
            ]);

        $this->assertSame(AppointmentChangeRequest::STATUS_PENDING, $request->fresh()->status);
        $this->assertSame($date, $appointment->fresh()->starts_at->toDateString());
    }

    public function test_admin_rejecting_request_keeps_appointment_unchanged(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);
        $appointment = Appointment::firstOrFail();

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'requested_date' => $date,
            'requested_time' => '11:00',
            'reason' => 'Cambio',
        ]);
        $request = AppointmentChangeRequest::firstOrFail();

        $this->actingAs($admin)->patch("/admin/solicitudes/{$request->id}", [
            'status' => 'rejected',
            'admin_note' => 'No disponible',
        ]);

        $this->assertSame('10:00', $appointment->fresh()->starts_at->format('H:i'));
        $this->assertSame(AppointmentChangeRequest::STATUS_REJECTED, $request->fresh()->status);
    }

    public function test_request_without_date_is_a_cancellation_request_and_approval_cancels(): void
    {
        $admin = $this->makeAdmin();
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '10:00',
        ]);
        $appointment = Appointment::firstOrFail();

        $this->actingAs($client)->post("/mi-cuenta/citas/{$appointment->id}/cambio", [
            'reason' => 'Ya no puedo asistir',
        ]);
        $request = AppointmentChangeRequest::firstOrFail();
        $this->assertSame(AppointmentChangeRequest::TYPE_CANCEL, $request->type);

        $this->actingAs($admin)->patch("/admin/solicitudes/{$request->id}", ['status' => 'approved']);

        $this->assertSame(Appointment::STATUS_CANCELLED, $appointment->fresh()->status);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\BarberTimeOff;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_loads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('business.name')
                ->has('services')
                ->has('barbers'));
    }

    public function test_booking_page_loads(): void
    {
        [$barber, $service] = $this->makeBarber();

        $this->get('/reservar')->assertOk();
    }

    public function test_availability_endpoint_returns_slots(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $response = $this->getJson('/reservar/disponibilidad?'.http_build_query([
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
        ]));

        $response->assertOk()->assertJsonStructure(['slots', 'duration']);
        $this->assertContains('10:00', $response->json('slots'));
        $this->assertSame(30, $response->json('duration'));
    }

    public function test_guest_can_book_an_available_slot(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $response = $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));

        $appointment = Appointment::firstOrFail();

        $response->assertRedirect('/reserva/'.$appointment->code);
        $this->assertSame('Cliente Invitado', $appointment->guest_name);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->status);
        $this->assertSame(300.0, (float) $appointment->price);
        $this->assertNull($appointment->client_id);
    }

    public function test_double_booking_the_same_slot_is_rejected(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));
        $this->assertSame(1, Appointment::count());

        $response = $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));

        $response->assertSessionHasErrors('starts_at');
        $this->assertSame(1, Appointment::count());
    }

    public function test_overlapping_appointment_is_rejected(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));
        $response = $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:15'));

        $response->assertSessionHasErrors('starts_at');
        $this->assertSame(1, Appointment::count());
    }

    public function test_booking_outside_schedule_is_rejected(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $response = $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '20:00'));

        $response->assertSessionHasErrors('starts_at');
        $this->assertSame(0, Appointment::count());
    }

    public function test_time_off_blocks_availability(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        BarberTimeOff::create([
            'barber_id' => $barber->id,
            'starts_at' => Carbon::parse($date.' 09:30'),
            'ends_at' => Carbon::parse($date.' 11:00'),
            'reason' => 'Junta',
        ]);

        $slots = $this->getJson('/reservar/disponibilidad?'.http_build_query([
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
        ]))->json('slots');

        $this->assertNotContains('10:00', $slots);
        $this->assertContains('11:00', $slots);
    }

    public function test_booked_slot_is_removed_from_availability(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));

        $slots = $this->getJson('/reservar/disponibilidad?'.http_build_query([
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
        ]))->json('slots');

        $this->assertNotContains('10:00', $slots);
        $this->assertContains('10:30', $slots);
    }

    public function test_registered_client_booking_is_linked_to_their_account(): void
    {
        [$barber, $service, $date] = $this->makeBarber();
        $client = $this->makeClient();

        $this->actingAs($client)->post('/reservar', [
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'date' => $date,
            'time' => '12:00',
        ]);

        $appointment = Appointment::firstOrFail();

        $this->assertSame($client->id, $appointment->client_id);
        $this->assertSame($client->email, $appointment->guest_email);
    }

    public function test_booking_stores_whatsapp_reminder_consent_only_when_selected(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $this->post('/reservar', [
            ...$this->bookingPayload($barber, $service, $date, '10:00'),
            'whatsapp_reminder_opt_in' => true,
        ]);

        $this->assertNotNull(Appointment::firstOrFail()->whatsapp_reminder_opt_in_at);
    }

    public function test_auto_confirm_disabled_creates_pending_appointment(): void
    {
        Setting::set('auto_confirm', '0');

        [$barber, $service, $date] = $this->makeBarber();

        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));

        $this->assertSame(Appointment::STATUS_PENDING, Appointment::firstOrFail()->status);
    }

    public function test_confirmation_page_loads_for_booked_appointment(): void
    {
        [$barber, $service, $date] = $this->makeBarber();

        $this->post('/reservar', $this->bookingPayload($barber, $service, $date, '10:00'));

        $appointment = Appointment::firstOrFail();

        $this->get('/reserva/'.$appointment->code)->assertOk();
    }
}

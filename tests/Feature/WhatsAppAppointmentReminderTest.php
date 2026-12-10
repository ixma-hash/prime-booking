<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppAppointmentReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));
        config([
            'services.whatsapp_cloud.access_token' => 'test-token',
            'services.whatsapp_cloud.phone_number_id' => '123456789',
            'services.whatsapp_cloud.api_version' => 'v23.0',
            'services.whatsapp_cloud.reminder_template' => 'recuerda_tu_cita_bro',
            'services.whatsapp_cloud.reminder_language' => 'es-EC',
        ]);
    }

    public function test_it_sends_and_marks_a_consented_appointment_once(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        $appointment = $this->appointmentWithOptIn();

        $this->artisan('appointments:send-reminders')->assertSuccessful();

        $appointment->refresh();
        $this->assertNotNull($appointment->reminded_at);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://graph.facebook.com/v23.0/123456789/messages'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '593991234567'
            && $request['template']['name'] === 'recuerda_tu_cita_bro'
            && $request['template']['language']['code'] === 'es_EC');

        $this->artisan('appointments:send-reminders')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_it_skips_cancelled_unconsented_and_phone_less_appointments(): void
    {
        Http::fake();

        $this->appointmentWithOptIn();
        Appointment::factory()->create([
            'starts_at' => now()->addMinutes(5),
            'ends_at' => now()->addMinutes(35),
        ]);
        Appointment::factory()->cancelled()->create([
            'starts_at' => now()->addMinutes(5),
            'ends_at' => now()->addMinutes(35),
            'whatsapp_reminder_opt_in_at' => now(),
        ]);
        Appointment::factory()->create([
            'client_id' => User::factory()->create(['phone' => null])->id,
            'starts_at' => now()->addMinutes(5),
            'ends_at' => now()->addMinutes(35),
            'whatsapp_reminder_opt_in_at' => now(),
        ]);

        $this->artisan('appointments:send-reminders')->assertExitCode(1);

        Http::assertSentCount(1);
    }

    public function test_it_does_not_mark_an_appointment_when_meta_rejects_the_send(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['code' => 100]], 400),
        ]);

        $appointment = $this->appointmentWithOptIn();

        $this->artisan('appointments:send-reminders')->assertExitCode(1);

        $this->assertNull($appointment->fresh()->reminded_at);
    }

    public function test_vercel_cron_endpoint_requires_a_bearer_secret(): void
    {
        config('services.vercel.cron_secret', 'long-test-cron-secret');

        $this->getJson('/api/cron/whatsapp-reminders')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthorized.']);
    }

    public function test_vercel_cron_endpoint_dispatches_the_reminder_command_for_a_valid_secret(): void
    {
        config([
            'services.vercel.cron_secret' => 'long-test-cron-secret',
            'services.whatsapp_cloud.access_token' => 'test-token',
            'services.whatsapp_cloud.phone_number_id' => '123456789',
        ]);
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);
        $appointment = $this->appointmentWithOptIn();

        $this->getJson('/api/cron/whatsapp-reminders', [
            'Authorization' => 'Bearer long-test-cron-secret',
        ])->assertOk()->assertJson(['status' => 'ok']);

        $this->assertNotNull($appointment->fresh()->reminded_at);
    }

    private function appointmentWithOptIn(): Appointment
    {
        return Appointment::factory()->create([
            'client_id' => User::factory()->create(['phone' => '+593 99 123 4567'])->id,
            'starts_at' => now()->addMinutes(5),
            'ends_at' => now()->addMinutes(35),
            'whatsapp_reminder_opt_in_at' => now(),
        ]);
    }
}

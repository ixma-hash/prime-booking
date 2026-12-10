<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_aggregates_daily_and_barber_revenue_without_changing_totals(): void
    {
        $admin = User::factory()->admin()->create();
        $barber = Barber::factory()->create();
        $service = Service::factory()->create();
        $today = today()->setTime(10, 0);

        Appointment::factory()->completed()->create([
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'starts_at' => $today,
            'ends_at' => $today->copy()->addMinutes(30),
            'income_amount' => 320,
            'income_recorded_at' => $today,
        ]);
        Appointment::factory()->create([
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'starts_at' => $today->copy()->addHour(),
            'ends_at' => $today->copy()->addMinutes(90),
            'price' => 100,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.today', 2)
                ->has('daily', 14)
                ->where('daily.13.date', today()->format('Y-m-d'))
                ->where('daily.13.count', 2)
                ->where('daily.13.revenue', 320)
                ->where('barberPerformance.0.completed', 1)
                ->where('barberPerformance.0.revenue', 320));
    }
}

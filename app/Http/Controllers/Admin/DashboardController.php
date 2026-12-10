<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $revenueMonth = Appointment::query()
            ->where('status', Appointment::STATUS_COMPLETED)
            ->whereNotNull('income_recorded_at')
            ->whereBetween('starts_at', [$monthStart, $monthEnd])
            ->sum('income_amount');

        $daily = collect(CarbonPeriod::create(now()->subDays(13), now()))
            ->map(function ($day) {
                return [
                    'date' => $day->format('Y-m-d'),
                    'label' => $day->translatedFormat('d M'),
                    'revenue' => (float) Appointment::query()
                        ->where('status', Appointment::STATUS_COMPLETED)
                        ->whereNotNull('income_recorded_at')
                        ->whereDate('starts_at', $day)
                        ->sum('income_amount'),
                    'count' => Appointment::query()->whereDate('starts_at', $day)->count(),
                ];
            });

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'today' => Appointment::whereDate('starts_at', today())->count(),
                'upcoming' => Appointment::active()->where('starts_at', '>=', now())->count(),
                'clients' => User::where('role', User::ROLE_CLIENT)->count(),
                'barbers' => Barber::where('is_active', true)->count(),
                'revenue_month' => (float) $revenueMonth,
                'revenue_today' => (float) Appointment::where('status', Appointment::STATUS_COMPLETED)->whereNotNull('income_recorded_at')->whereDate('starts_at', today())->sum('income_amount'),
                'pending_requests' => AppointmentChangeRequest::where('status', AppointmentChangeRequest::STATUS_PENDING)->count(),
                'completed_month' => Appointment::where('status', Appointment::STATUS_COMPLETED)->whereBetween('starts_at', [$monthStart, $monthEnd])->count(),
                'cancelled_month' => Appointment::where('status', Appointment::STATUS_CANCELLED)->whereBetween('starts_at', [$monthStart, $monthEnd])->count(),
            ],
            'todayAppointments' => Appointment::query()
                ->whereDate('starts_at', today())
                ->with(['client:id,name', 'barber.user:id,name', 'service:id,name,duration'])
                ->orderBy('starts_at')
                ->get()
                ->map(fn (Appointment $a) => [
                    'id' => $a->id,
                    'code' => $a->code,
                    'client' => $a->client_name,
                    'barber' => $a->barber?->name,
                    'service' => $a->service?->name,
                    'starts_at' => $a->starts_at->toIso8601String(),
                    'status' => $a->status,
                    'status_label' => $a->status_label,
                    'price' => (float) $a->price,
                ]),
            'daily' => $daily,
            'topServices' => Service::query()
                ->select('services.id', 'services.name', DB::raw('COUNT(appointments.id) as bookings'), DB::raw("SUM(CASE WHEN appointments.status = 'completed' AND appointments.income_recorded_at IS NOT NULL THEN appointments.income_amount ELSE 0 END) as revenue"))
                ->leftJoin('appointments', 'appointments.service_id', '=', 'services.id')
                ->groupBy('services.id', 'services.name')
                ->orderByDesc('bookings')
                ->limit(5)
                ->get(),
            'barberPerformance' => Barber::query()
                ->active()
                ->with('user:id,name')
                ->withCount(['appointments as completed_count' => fn ($q) => $q->where('status', Appointment::STATUS_COMPLETED)->whereBetween('starts_at', [$monthStart, $monthEnd])])
                ->get()
                ->map(fn (Barber $b) => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'completed' => $b->completed_count,
                    'revenue' => (float) $b->appointments()
                        ->where('status', Appointment::STATUS_COMPLETED)
                        ->whereNotNull('income_recorded_at')
                        ->whereBetween('starts_at', [$monthStart, $monthEnd])
                        ->sum('income_amount'),
                ])
                ->sortByDesc('revenue')
                ->values(),
            'pendingRequests' => AppointmentChangeRequest::query()
                ->where('status', AppointmentChangeRequest::STATUS_PENDING)
                ->with(['appointment.service:id,name', 'requester:id,name'])
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (AppointmentChangeRequest $r) => [
                    'id' => $r->id,
                    'type' => $r->type,
                    'type_label' => $r->type_label,
                    'reason' => $r->reason,
                    'requester' => $r->requester?->name,
                    'appointment_code' => $r->appointment?->code,
                    'service' => $r->appointment?->service?->name,
                    'requested_starts_at' => $r->requested_starts_at?->toIso8601String(),
                    'created_at' => $r->created_at->diffForHumans(),
                ]),
        ]);
    }
}

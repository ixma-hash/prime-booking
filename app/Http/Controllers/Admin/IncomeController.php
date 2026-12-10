<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class IncomeController extends Controller
{
    public function index(Request $request): Response
    {
        $from = $request->filled('date_from')
            ? Carbon::createFromFormat('Y-m-d', $request->string('date_from')->toString())->startOfDay()
            : now()->startOfMonth();

        $to = $request->filled('date_to')
            ? Carbon::createFromFormat('Y-m-d', $request->string('date_to')->toString())->endOfDay()
            : now()->endOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $finished = Appointment::query()
            ->where('status', Appointment::STATUS_COMPLETED)
            ->whereBetween('starts_at', [$from, $to]);

        $recorded = (clone $finished)->whereNotNull('income_recorded_at');

        $total = (float) (clone $recorded)->sum('income_amount');
        $count = (clone $recorded)->count();
        $completedCount = (clone $finished)->count();
        $pendingCount = (clone $finished)->whereNull('income_recorded_at')->count();
        $pendingTotal = (float) (clone $finished)->whereNull('income_recorded_at')->sum('price');

        $daily = collect(CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()))
            ->map(fn ($day) => [
                'date' => $day->format('Y-m-d'),
                'label' => $day->translatedFormat('d M'),
                'revenue' => (float) Appointment::query()
                    ->where('status', Appointment::STATUS_COMPLETED)
                    ->whereNotNull('income_recorded_at')
                    ->whereDate('starts_at', $day)
                    ->sum('income_amount'),
                'count' => Appointment::query()
                    ->where('status', Appointment::STATUS_COMPLETED)
                    ->whereDate('starts_at', $day)
                    ->count(),
            ])
            ->values();

        $byService = Appointment::query()
            ->select('services.name', DB::raw('COUNT(appointments.id) as count'), DB::raw('SUM(appointments.income_amount) as revenue'))
            ->join('services', 'services.id', '=', 'appointments.service_id')
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->whereNotNull('appointments.income_recorded_at')
            ->whereBetween('appointments.starts_at', [$from, $to])
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('revenue')
            ->get();

        $byBarber = Appointment::query()
            ->select('users.name', DB::raw('COUNT(appointments.id) as count'), DB::raw('SUM(appointments.income_amount) as revenue'))
            ->join('barbers', 'barbers.id', '=', 'appointments.barber_id')
            ->join('users', 'users.id', '=', 'barbers.user_id')
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->whereNotNull('appointments.income_recorded_at')
            ->whereBetween('appointments.starts_at', [$from, $to])
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('revenue')
            ->get();

        $pendingIncome = (clone $finished)
            ->whereNull('income_recorded_at')
            ->with(['client:id,name', 'barber.user:id,name', 'service:id,name'])
            ->orderByDesc('ends_at')
            ->limit(50)
            ->get()
            ->map(fn (Appointment $a) => [
                'id' => $a->id,
                'code' => $a->code,
                'client' => $a->client_name,
                'barber' => $a->barber?->name,
                'service' => $a->service?->name,
                'starts_at' => $a->starts_at->toIso8601String(),
                'price' => (float) $a->price,
            ]);

        $statusBreakdown = Appointment::query()
            ->select('status', DB::raw('COUNT(*) as count'))
            ->whereBetween('starts_at', [$from, $to])
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->status => $row->count]);

        return Inertia::render('Admin/Income', [
            'filters' => [
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
            ],
            'summary' => [
                'total' => $total,
                'count' => $count,
                'average' => $count > 0 ? $total / $count : 0,
                'completed' => $completedCount,
                'pending_count' => $pendingCount,
                'pending_total' => $pendingTotal,
                'appointments' => Appointment::whereBetween('starts_at', [$from, $to])->count(),
            ],
            'daily' => $daily,
            'byService' => $byService,
            'byBarber' => $byBarber,
            'statusBreakdown' => $statusBreakdown,
            'pendingIncome' => $pendingIncome,
            'barbers' => Barber::with('user:id,name')->get()->map(fn (Barber $b) => ['id' => $b->id, 'name' => $b->name]),
            'services' => Service::orderBy('name')->get(['id', 'name']),
        ]);
    }
}

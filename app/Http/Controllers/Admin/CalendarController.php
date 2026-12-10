<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $view = $request->string('view')->toString();
        $view = in_array($view, ['day', 'week', 'month'], true) ? $view : 'day';

        $anchor = $request->filled('date')
            ? Carbon::createFromFormat('Y-m-d', $request->string('date')->toString())
            : Carbon::today();

        [$start, $end] = match ($view) {
            'day' => [$anchor->copy()->startOfDay(), $anchor->copy()->endOfDay()],
            'month' => [$anchor->copy()->startOfMonth()->startOfWeek(), $anchor->copy()->endOfMonth()->endOfWeek()],
            default => [$anchor->copy()->startOfWeek(), $anchor->copy()->endOfWeek()],
        };

        $barberId = $request->integer('barber_id') ?: null;

        $appointments = Appointment::query()
            ->whereBetween('starts_at', [$start, $end])
            ->when($barberId, fn ($q) => $q->where('barber_id', $barberId))
            ->with(['client:id,name', 'barber.user:id,name', 'service:id,name,duration'])
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Appointment $a) => [
                'id' => $a->id,
                'code' => $a->code,
                'client' => $a->client_name,
                'barber_id' => $a->barber_id,
                'barber' => $a->barber?->name,
                'service' => $a->service?->name,
                'starts_at' => $a->starts_at->toIso8601String(),
                'ends_at' => $a->ends_at->toIso8601String(),
                'status' => $a->status,
                'status_label' => $a->status_label,
                'price' => (float) $a->price,
                'income_amount' => $a->income_amount !== null ? (float) $a->income_amount : null,
                'income_recorded_at' => $a->income_recorded_at?->toIso8601String(),
                'has_income' => $a->hasRecordedIncome(),
            ]);

        return Inertia::render('Admin/Calendar', [
            'appointments' => $appointments,
            'barbers' => Barber::query()
                ->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhereHas('appointments', fn ($appointments) => $appointments->whereBetween('starts_at', [$start, $end])))
                ->with('user:id,name')
                ->get()
                ->map(fn (Barber $b) => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'avatar_color' => $b->avatar_color,
                    'service_ids' => $b->services()->pluck('services.id')->values(),
                ]),
            'services' => Service::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'duration', 'price']),
            'clients' => User::query()
                ->where('role', User::ROLE_CLIENT)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone']),
            'filters' => [
                'view' => $view,
                'date' => $anchor->format('Y-m-d'),
                'barber_id' => $barberId,
                'range_start' => $start->toDateString(),
                'range_end' => $end->toDateString(),
            ],
            'summary' => [
                'total' => $appointments->count(),
                'revenue' => (float) $appointments->where('status', Appointment::STATUS_COMPLETED)->sum('income_amount'),
                'pending' => $appointments->where('status', Appointment::STATUS_PENDING)->count(),
                'confirmed' => $appointments->where('status', Appointment::STATUS_CONFIRMED)->count(),
            ],
        ]);
    }
}

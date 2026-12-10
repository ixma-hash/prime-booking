<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Barber;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AgendaController extends Controller
{
    public function index(Request $request): Response
    {
        $barber = $this->barber($request);

        $view = in_array($request->string('view')->toString(), ['day', 'week'], true) ? $request->string('view')->toString() : 'week';
        $date = $request->filled('date')
            ? Carbon::createFromFormat('Y-m-d', $request->string('date')->toString())
            : Carbon::today();

        [$start, $end] = $view === 'week'
            ? [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()]
            : [$date->copy()->startOfDay(), $date->copy()->endOfDay()];

        $appointments = $barber->appointments()
            ->whereBetween('starts_at', [$start, $end])
            ->with(['client:id,name,email,phone', 'service:id,name,duration,price'])
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Appointment $a) => [
                'id' => $a->id,
                'code' => $a->code,
                'client' => $a->client_name,
                'client_phone' => $a->client_phone,
                'client_email' => $a->client_email,
                'service' => $a->service?->name,
                'duration' => $a->service?->duration,
                'price' => (float) $a->price,
                'income_amount' => $a->income_amount !== null ? (float) $a->income_amount : null,
                'income_recorded_at' => $a->income_recorded_at?->toIso8601String(),
                'has_income' => $a->hasRecordedIncome(),
                'starts_at' => $a->starts_at->toIso8601String(),
                'ends_at' => $a->ends_at->toIso8601String(),
                'status' => $a->status,
                'status_label' => $a->status_label,
                'notes' => $a->notes,
            ]);

        $monthStart = now()->startOfMonth();

        return Inertia::render('Barber/Calendar', [
            'barber' => [
                'id' => $barber->id,
                'name' => $barber->name,
                'specialty' => $barber->specialty,
            ],
            'appointments' => $appointments,
            'filters' => [
                'date' => $date->format('Y-m-d'),
                'view' => $view,
                'range_start' => $start->toDateString(),
                'range_end' => $end->toDateString(),
            ],
            'stats' => [
                'today' => $barber->appointments()->whereDate('starts_at', today())->count(),
                'upcoming' => $barber->appointments()->active()->where('starts_at', '>=', now())->count(),
                'completed_month' => $barber->appointments()->where('status', Appointment::STATUS_COMPLETED)->where('starts_at', '>=', $monthStart)->count(),
                'earnings_month' => (float) $barber->appointments()->where('status', Appointment::STATUS_COMPLETED)->whereNotNull('income_recorded_at')->where('starts_at', '>=', $monthStart)->sum('income_amount'),
                'clients' => $barber->appointments()->whereNotNull('client_id')->distinct('client_id')->count('client_id')
                    + $barber->appointments()->whereNull('client_id')->whereNotNull('guest_email')->distinct('guest_email')->count('guest_email'),
            ],
            'today' => now()->toDateString(),
        ]);
    }

    private function barber(Request $request): Barber
    {
        $barber = $request->user()->barber;

        abort_if(! $barber || ! $barber->is_active, 403, 'Tu perfil de barbero no está activo.');

        return $barber;
    }
}

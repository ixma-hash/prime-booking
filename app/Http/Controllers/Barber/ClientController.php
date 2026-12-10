<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request): Response
    {
        $barber = $request->user()->barber;

        abort_if(! $barber, 403);

        $appointments = $barber->appointments()
            ->with('client:id,name,email,phone')
            ->orderByDesc('starts_at')
            ->get();

        $clients = $appointments
            ->groupBy(fn (Appointment $a) => $a->client_id
                ? 'user-'.$a->client_id
                : 'guest-'.strtolower($a->client_email ?: $a->client_phone ?: (string) $a->id))
            ->map(function ($group) {
                $latest = $group->first();
                $completed = $group->where('status', Appointment::STATUS_COMPLETED);
                $next = $group
                    ->whereIn('status', Appointment::ACTIVE_STATUSES)
                    ->filter(fn (Appointment $a) => $a->starts_at->isFuture())
                    ->sortBy('starts_at')
                    ->first();

                return [
                    'name' => $latest->client_name,
                    'email' => $latest->client_email,
                    'phone' => $latest->client_phone,
                    'visits' => $completed->count(),
                    'total' => (float) $completed->sum('price'),
                    'last_visit' => $latest->starts_at->toIso8601String(),
                    'next_visit' => $next?->starts_at?->toIso8601String(),
                    'appointments' => $group->take(8)->map(fn (Appointment $a) => [
                        'id' => $a->id,
                        'code' => $a->code,
                        'service' => $a->service?->name,
                        'starts_at' => $a->starts_at->toIso8601String(),
                        'status' => $a->status,
                        'status_label' => $a->status_label,
                        'price' => (float) $a->price,
                    ])->values(),
                ];
            })
            ->values();

        return Inertia::render('Barber/Clients', [
            'clients' => $clients,
        ]);
    }
}

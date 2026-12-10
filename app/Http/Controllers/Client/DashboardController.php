<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $upcoming = Appointment::query()
            ->where('client_id', $user->id)
            ->active()
            ->where('starts_at', '>=', now())
            ->with(['barber.user:id,name', 'service:id,name,duration,price'])
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Appointment $a) => $this->serialize($a));

        $history = Appointment::query()
            ->where('client_id', $user->id)
            ->where(function ($q) {
                $q->where('starts_at', '<', now())
                    ->orWhereIn('status', [Appointment::STATUS_COMPLETED, Appointment::STATUS_CANCELLED, Appointment::STATUS_NO_SHOW]);
            })
            ->with(['barber.user:id,name', 'service:id,name,duration,price'])
            ->orderByDesc('starts_at')
            ->limit(30)
            ->get()
            ->map(fn (Appointment $a) => $this->serialize($a));

        $pendingRequests = $user->changeRequests()
            ->where('status', 'pending')
            ->with('appointment.service:id,name')
            ->latest()
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'type' => $r->type,
                'type_label' => $r->type_label,
                'reason' => $r->reason,
                'requested_starts_at' => $r->requested_starts_at?->toIso8601String(),
                'status' => $r->status,
                'appointment_code' => $r->appointment?->code,
                'service' => $r->appointment?->service?->name,
            ]);

        return Inertia::render('Client/Dashboard', [
            'upcoming' => $upcoming,
            'history' => $history,
            'pendingRequests' => $pendingRequests,
            'favoriteBarbers' => Barber::query()
                ->active()
                ->with('user:id,name,avatar_color')
                ->get()
                ->map(fn (Barber $b) => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'specialty' => $b->specialty,
                    'avatar_color' => $b->avatar_color,
                ]),
            'stats' => [
                'total' => Appointment::where('client_id', $user->id)->count(),
                'completed' => Appointment::where('client_id', $user->id)->where('status', Appointment::STATUS_COMPLETED)->count(),
                'upcoming' => $upcoming->count(),
                'spent' => (float) Appointment::where('client_id', $user->id)->where('status', Appointment::STATUS_COMPLETED)->sum('price'),
            ],
            'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'duration', 'price']),
        ]);
    }

    private function serialize(Appointment $a): array
    {
        return [
            'id' => $a->id,
            'code' => $a->code,
            'barber' => $a->barber?->name,
            'service' => $a->service?->name,
            'duration' => $a->service?->duration,
            'price' => (float) $a->price,
            'starts_at' => $a->starts_at->toIso8601String(),
            'ends_at' => $a->ends_at->toIso8601String(),
            'status' => $a->status,
            'status_label' => $a->status_label,
            'can_cancel' => $a->canBeCancelled(),
            'notes' => $a->notes,
        ];
    }
}

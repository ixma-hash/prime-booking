<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::query()->where('role', User::ROLE_CLIENT);

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $clients = $query
            ->withCount('appointments')
            ->withSum(['appointments as revenue' => fn ($q) => $q->where('status', Appointment::STATUS_COMPLETED)], 'price')
            ->withMax('appointments as last_visit', 'starts_at')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'is_active' => $u->is_active,
                'appointments_count' => $u->appointments_count,
                'revenue' => (float) ($u->revenue ?? 0),
                'last_visit' => $u->last_visit,
                'favorite_barber_id' => $u->favorite_barber_id,
            ]);

        return Inertia::render('Admin/Clients', [
            'clients' => $clients,
            'filters' => $request->only(['q']),
        ]);
    }

    public function show(User $client): Response
    {
        abort_if(! $client->isClient(), 404);

        $appointments = $client->appointments()
            ->with(['barber.user:id,name', 'service:id,name,duration,price'])
            ->orderByDesc('starts_at')
            ->get();

        return Inertia::render('Admin/ClientShow', [
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'is_active' => $client->is_active,
                'created_at' => $client->created_at->toIso8601String(),
                'favorite_barber' => $client->favoriteBarber?->name,
            ],
            'appointments' => $appointments->map(fn (Appointment $a) => [
                'id' => $a->id,
                'code' => $a->code,
                'barber' => $a->barber?->name,
                'service' => $a->service?->name,
                'starts_at' => $a->starts_at->toIso8601String(),
                'status' => $a->status,
                'status_label' => $a->status_label,
                'price' => (float) $a->price,
                'notes' => $a->notes,
            ]),
            'stats' => [
                'total' => $appointments->count(),
                'completed' => $appointments->where('status', Appointment::STATUS_COMPLETED)->count(),
                'cancelled' => $appointments->where('status', Appointment::STATUS_CANCELLED)->count(),
                'spent' => (float) $appointments->where('status', Appointment::STATUS_COMPLETED)->sum('price'),
            ],
            'changeRequests' => $client->changeRequests()
                ->with('appointment.service:id,name')
                ->latest()
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'type_label' => $r->type_label,
                    'reason' => $r->reason,
                    'status' => $r->status,
                    'created_at' => $r->created_at->toIso8601String(),
                    'appointment_code' => $r->appointment?->code,
                    'service' => $r->appointment?->service?->name,
                ]),
        ]);
    }

    public function update(Request $request, User $client): RedirectResponse
    {
        abort_if(! $client->isClient(), 404);

        $validated = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($client->id)],
                'phone' => ['nullable', 'string', 'max:30'],
                'is_active' => ['required', 'boolean'],
        ]);

        $client->update($validated);

        return back()->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(User $client): RedirectResponse
    {
        abort_if(! $client->isClient(), 404);

        if ($client->appointments()->exists()) {
                $client->update(['is_active' => false]);

                return back()->with('success', 'El cliente tiene citas registradas; se desactivó para conservar su historial.');
        }

        $client->delete();

        return back()->with('success', 'Cliente eliminado correctamente.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class BarberController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Barbers', [
            'barbers' => Barber::query()
                ->with(['user:id,name,email,phone,is_active,avatar_color', 'services:id,name'])
                ->withCount(['appointments', 'appointments as completed_count' => fn ($q) => $q->where('status', 'completed')])
                ->orderBy('id')
                ->get()
                ->map(fn (Barber $b) => [
                    'id' => $b->id,
                    'user_id' => $b->user_id,
                    'name' => $b->name,
                    'email' => $b->user?->email,
                    'phone' => $b->user?->phone,
                    'bio' => $b->bio,
                    'specialty' => $b->specialty,
                    'avatar_color' => $b->avatar_color,
                    'is_active' => $b->is_active,
                    'slot_interval' => $b->slot_interval,
                    'service_ids' => $b->services->pluck('id')->values(),
                    'appointments_count' => $b->appointments_count,
                    'completed_count' => $b->completed_count,
                    'schedules_count' => $b->schedules()->count(),
                ]),
            'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBarber($request);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role' => User::ROLE_BARBER,
                'is_active' => $validated['is_active'] ?? true,
                'avatar_color' => $validated['avatar_color'] ?? $this->randomColor(),
            ]);

            $barber = Barber::create([
                'user_id' => $user->id,
                'bio' => $validated['bio'] ?? null,
                'specialty' => $validated['specialty'] ?? null,
                'avatar_color' => $user->avatar_color,
                'is_active' => $validated['is_active'] ?? true,
                'slot_interval' => $validated['slot_interval'] ?? 15,
            ]);

            $barber->services()->sync($validated['service_ids'] ?? []);

            for ($weekday = 1; $weekday <= 6; $weekday++) {
                Schedule::create([
                    'barber_id' => $barber->id,
                    'weekday' => $weekday,
                    'start_time' => '09:00:00',
                    'end_time' => '18:00:00',
                    'is_active' => true,
                ]);
            }
        });

        return back()->with('success', 'Barbero creado con horario por defecto (Lun-Sáb 09:00-18:00).');
    }

    public function update(Request $request, Barber $barber): RedirectResponse
    {
        $validated = $this->validateBarber($request, $barber);

        DB::transaction(function () use ($validated, $barber) {
            $barber->user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'avatar_color' => $validated['avatar_color'] ?? $barber->user->avatar_color,
            ]);

            if (! empty($validated['password'])) {
                $barber->user->update(['password' => $validated['password']]);
            }

            $barber->update([
                'bio' => $validated['bio'] ?? null,
                'specialty' => $validated['specialty'] ?? null,
                'avatar_color' => $validated['avatar_color'] ?? $barber->avatar_color,
                'is_active' => $validated['is_active'] ?? true,
                'slot_interval' => $validated['slot_interval'] ?? $barber->slot_interval,
            ]);

            $barber->services()->sync($validated['service_ids'] ?? []);
        });

        return back()->with('success', 'Barbero actualizado.');
    }

    public function destroy(Barber $barber): RedirectResponse
    {
        if ($barber->appointments()->exists()) {
            $barber->update(['is_active' => false]);
            $barber->user->update(['is_active' => false]);

            return back()->with('success', 'El barbero tiene citas registradas; se desactivó para conservar el historial.');
        }

        $barber->user->delete();

        return back()->with('success', 'Barbero eliminado.');
    }

    private function validateBarber(Request $request, ?Barber $barber = null): array
    {
        if ($barber && ! $request->filled('password')) {
            $request->merge(['password' => null]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($barber?->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$barber ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'bio' => ['nullable', 'string', 'max:1000'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'avatar_color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
            'slot_interval' => ['nullable', 'integer', 'between:5,120'],
            'service_ids' => ['array'],
            'service_ids.*' => ['integer', Rule::exists('services', 'id')],
        ]);
    }

    private function randomColor(): string
    {
        $colors = ['#0a0a0a', '#3f3f46', '#52525b', '#7c2d12', '#1e3a5f', '#334155'];

        return $colors[array_rand($colors)];
    }
}

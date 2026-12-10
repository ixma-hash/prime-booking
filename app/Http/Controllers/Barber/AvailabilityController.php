<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\BarberTimeOff;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AvailabilityController extends Controller
{
    public function index(Request $request): Response
    {
        $barber = $this->barber($request);

        $schedules = $barber->schedules()
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get()
            ->groupBy('weekday')
            ->map(fn ($items) => $items->map(fn (Schedule $s) => [
                'id' => $s->id,
                'start_time' => substr($s->start_time, 0, 5),
                'end_time' => substr($s->end_time, 0, 5),
                'is_active' => $s->is_active,
            ])->values());

        return Inertia::render('Barber/Availability', [
            'barber' => [
                'id' => $barber->id,
                'name' => $barber->name,
                'slot_interval' => $barber->slot_interval,
            ],
            'schedules' => $schedules,
            'timeOffs' => $barber->timeOffs()
                ->where('ends_at', '>=', now())
                ->orderBy('starts_at')
                ->get()
                ->map(fn (BarberTimeOff $t) => [
                    'id' => $t->id,
                    'starts_at' => $t->starts_at->toIso8601String(),
                    'ends_at' => $t->ends_at->toIso8601String(),
                    'reason' => $t->reason,
                ]),
            'weekdays' => Schedule::weekdayNames(),
        ]);
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $barber = $this->barber($request);

        $validated = $request->validate([
            'weekday' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $start = $this->normalizeTime($validated['start_time']);
        $end = $this->normalizeTime($validated['end_time']);

        $conflict = $barber->schedules()
            ->where('weekday', $validated['weekday'])
            ->where('is_active', true)
            ->where(function ($query) use ($start, $end) {
                $query->whereTime('start_time', '<', $end)
                    ->whereTime('end_time', '>', $start);
            })
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'start_time' => 'Ese bloque se superpone con otro horario existente.',
            ]);
        }

        $barber->schedules()->create([
            'weekday' => $validated['weekday'],
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => true,
        ]);

        return back()->with('success', 'Horario agregado.');
    }

    public function destroySchedule(Request $request, Schedule $schedule): RedirectResponse
    {
        $barber = $this->barber($request);

        abort_if((int) $schedule->barber_id !== (int) $barber->id, 403);

        $schedule->delete();

        return back()->with('success', 'Horario eliminado.');
    }

    public function storeTimeOff(Request $request): RedirectResponse
    {
        $barber = $this->barber($request);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);

        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $validated['date'].' '.$validated['start_time']);
        $endsAt = Carbon::createFromFormat('Y-m-d H:i', $validated['date'].' '.$validated['end_time']);

        if ($startsAt->isPast()) {
            throw ValidationException::withMessages([
                'date' => 'No puedes registrar un descanso en el pasado.',
            ]);
        }

        $barber->timeOffs()->create([
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'reason' => $validated['reason'] ?? null,
        ]);

        return back()->with('success', 'Descanso registrado.');
    }

    public function destroyTimeOff(Request $request, BarberTimeOff $timeOff): RedirectResponse
    {
        $barber = $this->barber($request);

        abort_if((int) $timeOff->barber_id !== (int) $barber->id, 403);

        $timeOff->delete();

        return back()->with('success', 'Descanso eliminado.');
    }

    private function normalizeTime(string $time): string
    {
        return Carbon::createFromFormat('H:i', $time)->format('H:i:s');
    }

    private function barber(Request $request): Barber
    {
        $barber = $request->user()->barber;

        abort_if(! $barber, 403, 'Tu perfil de barbero no existe.');

        return $barber;
    }
}

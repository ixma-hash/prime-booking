<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function __construct(private AppointmentNotifier $notifier) {}

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $barber = $request->user()->barber;

        abort_if(! $barber || (int) $appointment->barber_id !== (int) $barber->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Appointment::STATUSES)],
        ]);

        $status = $validated['status'];

        $attributes = ['status' => $status];

        if ($status === Appointment::STATUS_COMPLETED) {
            $attributes['completed_at'] = now();
        } else {
            $attributes['income_amount'] = null;
            $attributes['income_recorded_at'] = null;
            $attributes['income_recorded_by'] = null;
        }

        if ($status === Appointment::STATUS_CANCELLED) {
            $attributes['cancelled_at'] = now();
        }

        $appointment->update($attributes);
        $this->notifier->statusChanged($appointment, $appointment->status_label);

        return back()->with('success', "Cita {$appointment->code} actualizada a {$appointment->status_label}.");
    }

    public function recordIncome(Request $request, Appointment $appointment): RedirectResponse
    {
        $barber = $request->user()->barber;

        abort_if(! $barber || (int) $appointment->barber_id !== (int) $barber->id, 403);

        if ($appointment->status !== Appointment::STATUS_COMPLETED) {
            return back()->withErrors([
                'income_amount' => 'Solo puedes registrar el ingreso de citas completadas.',
            ]);
        }

        $validated = $request->validate([
            'income_amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        $appointment->update([
            'income_amount' => $validated['income_amount'],
            'income_recorded_at' => now(),
            'income_recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', "Ingreso de la cita {$appointment->code} guardado.");
    }
}

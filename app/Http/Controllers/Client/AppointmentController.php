<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\Setting;
use App\Services\AppointmentNotifier;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function __construct(private AppointmentNotifier $notifier) {}

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeOwnership($request, $appointment);

        if (! $appointment->canBeCancelled()) {
            throw ValidationException::withMessages([
                'appointment' => 'Esta cita ya no puede cancelarse.',
            ]);
        }

        $appointment->update([
            'status' => Appointment::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $this->notifier->statusChanged($appointment, 'cancelada');

        return back()->with('success', 'Tu cita fue cancelada.');
    }

    public function requestChange(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeOwnership($request, $appointment);

        if (! $appointment->canBeCancelled()) {
            throw ValidationException::withMessages([
                'appointment' => 'No puedes solicitar cambios para esta cita.',
            ]);
        }

        $maxDate = today()->addDays((int) Setting::get('max_days_ahead', '60'))->toDateString();
        $validated = $request->validate([
            'requested_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', "before_or_equal:{$maxDate}"],
            'requested_time' => ['nullable', 'date_format:H:i', 'required_with:requested_date'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if (! empty($validated['requested_time']) && empty($validated['requested_date'])) {
            throw ValidationException::withMessages([
                'requested_time' => 'Indica también la nueva fecha para solicitar un cambio de horario.',
            ]);
        }

        $requestedStartsAt = null;
        if (! empty($validated['requested_date']) && ! empty($validated['requested_time'])) {
            $requestedStartsAt = Carbon::createFromFormat('Y-m-d H:i', $validated['requested_date'].' '.$validated['requested_time']);
        }

        $hasPending = $appointment->changeRequests()
            ->where('status', AppointmentChangeRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            return back()->with('error', 'Ya tienes una solicitud pendiente para esta cita.');
        }

        AppointmentChangeRequest::create([
            'appointment_id' => $appointment->id,
            'requested_by' => $request->user()->id,
            'type' => $requestedStartsAt ? AppointmentChangeRequest::TYPE_RESCHEDULE : AppointmentChangeRequest::TYPE_CANCEL,
            'requested_starts_at' => $requestedStartsAt,
            'reason' => $validated['reason'],
            'status' => AppointmentChangeRequest::STATUS_PENDING,
        ]);

        return back()->with('success', 'Solicitud enviada. Te contactaremos pronto.');
    }

    private function authorizeOwnership(Request $request, Appointment $appointment): void
    {
        if ((int) $appointment->client_id !== (int) $request->user()->id) {
            abort(403);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentNotifier;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function __construct(
        private BookingService $booking,
        private AppointmentNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $query = Appointment::query()
            ->with(['client:id,name,email,phone', 'barber.user:id,name', 'service:id,name,duration']);

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('guest_name', 'like', "%{$search}%")
                    ->orWhere('guest_email', 'like', "%{$search}%")
                    ->orWhere('guest_phone', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->toString()) {
            if (in_array($status, Appointment::STATUSES, true)) {
                $query->where('status', $status);
            }
        }

        if ($barberId = $request->integer('barber_id')) {
            $query->where('barber_id', $barberId);
        }

        if ($from = $request->string('date_from')->toString()) {
            $query->whereDate('starts_at', '>=', $from);
        }

        if ($to = $request->string('date_to')->toString()) {
            $query->whereDate('starts_at', '<=', $to);
        }

        $appointments = $query->orderByDesc('starts_at')->paginate(15)->withQueryString();

        return Inertia::render('Admin/Appointments', [
            'appointments' => $appointments->through(fn (Appointment $a) => $this->serialize($a)),
            'filters' => $request->only(['q', 'status', 'barber_id', 'date_from', 'date_to']),
            'barbers' => $this->barbers(),
            'services' => $this->services(),
            'clients' => $this->clients(),
            'statuses' => collect(Appointment::STATUSES)->map(fn ($s) => [
                'value' => $s,
                'label' => (new Appointment(['status' => $s]))->status_label,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'barber_id' => ['required', 'integer', Rule::exists('barbers', 'id')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'client_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_CLIENT)],
            'guest_name' => ['nullable', 'string', 'max:120'],
            'guest_email' => ['nullable', 'email', 'max:180'],
            'guest_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
            'whatsapp_reminder_opt_in' => ['sometimes', 'boolean'],
        ]);

        $client = ! empty($validated['client_id']) ? User::find($validated['client_id']) : null;

        if (! $client && empty($validated['guest_name'])) {
            return back()->withErrors(['guest_name' => 'Selecciona un cliente o escribe el nombre.'])->withInput();
        }

        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $validated['date'].' '.$validated['time']);

        $this->booking->book([
            'service_id' => $validated['service_id'],
            'barber_id' => $validated['barber_id'],
            'starts_at' => $startsAt->toDateTimeString(),
            'client_id' => $client?->id,
            'guest_name' => $client?->name ?? $validated['guest_name'],
            'guest_email' => $client?->email ?? ($validated['guest_email'] ?? null),
            'guest_phone' => $client?->phone ?? ($validated['guest_phone'] ?? null),
            'notes' => $validated['notes'] ?? null,
            'whatsapp_reminder_opt_in' => (bool) ($validated['whatsapp_reminder_opt_in'] ?? false),
        ], $request->user());

        return back()->with('success', 'Cita creada correctamente.');
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Appointment::STATUSES)],
        ]);

        $attributes = ['status' => $validated['status']];

        if ($validated['status'] === Appointment::STATUS_COMPLETED) {
            $attributes['completed_at'] = now();
        } else {
            $attributes['income_amount'] = null;
            $attributes['income_recorded_at'] = null;
            $attributes['income_recorded_by'] = null;
        }

        if ($validated['status'] === Appointment::STATUS_CANCELLED) {
            $attributes['cancelled_at'] = now();
        }

        $appointment->update($attributes);
        $this->notifier->statusChanged($appointment, $appointment->status_label);

        return back()->with('success', "Cita {$appointment->code} actualizada.");
    }

    public function recordIncome(Request $request, Appointment $appointment): RedirectResponse
    {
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

    public function reschedule(Request $request, Appointment $appointment): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        $start = Carbon::createFromFormat('Y-m-d H:i', $validated['date'].' '.$validated['time']);

        $this->booking->reschedule($appointment, $start);

        return back()->with('success', 'Cita reprogramada.');
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        $code = $appointment->code;
        $appointment->delete();

        return back()->with('success', "Cita {$code} eliminada.");
    }

    public function changeRequests(Request $request): Response
    {
        $query = AppointmentChangeRequest::query()
            ->with(['appointment.service:id,name', 'appointment.barber.user:id,name', 'requester:id,name,email', 'resolver:id,name']);

        if ($status = $request->string('status')->toString()) {
            if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
                $query->where('status', $status);
            }
        }

        return Inertia::render('Admin/ChangeRequests', [
            'requests' => $query->latest()->paginate(15)->withQueryString()->through(fn ($r) => [
                'id' => $r->id,
                'type' => $r->type,
                'type_label' => $r->type_label,
                'reason' => $r->reason,
                'status' => $r->status,
                'admin_note' => $r->admin_note,
                'requested_starts_at' => $r->requested_starts_at?->toIso8601String(),
                'created_at' => $r->created_at->toIso8601String(),
                'appointment' => $r->appointment ? [
                    'code' => $r->appointment->code,
                    'service' => $r->appointment->service?->name,
                    'barber' => $r->appointment->barber?->name,
                    'starts_at' => $r->appointment->starts_at->toIso8601String(),
                    'status' => $r->appointment->status,
                ] : null,
                'requester' => $r->requester?->name,
                'resolver' => $r->resolver?->name,
            ]),
            'filters' => $request->only(['status']),
        ]);
    }

    public function resolveRequest(Request $request, AppointmentChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $appointment = $changeRequest->appointment;

        if ($validated['status'] === 'rejected') {
            $changeRequest->update([
                'status' => AppointmentChangeRequest::STATUS_REJECTED,
                'admin_note' => $validated['admin_note'] ?? null,
                'resolved_by' => $request->user()->id,
                'resolved_at' => now(),
            ]);

            return back()->with('success', 'Solicitud rechazada.');
        }

        if ($changeRequest->type === AppointmentChangeRequest::TYPE_CANCEL) {
            if ($appointment->canBeCancelled()) {
                $appointment->update([
                    'status' => Appointment::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ]);
                $this->notifier->statusChanged($appointment, 'cancelada');
            }
        } elseif ($changeRequest->requested_starts_at) {
            $this->booking->reschedule($appointment, $changeRequest->requested_starts_at);
        }

        $changeRequest->update([
            'status' => AppointmentChangeRequest::STATUS_APPROVED,
            'admin_note' => $validated['admin_note'] ?? null,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return back()->with('success', 'Solicitud aprobada.');
    }

    private function serialize(Appointment $a): array
    {
        return [
            'id' => $a->id,
            'code' => $a->code,
            'client' => $a->client_name,
            'client_email' => $a->client_email,
            'client_phone' => $a->client_phone,
            'client_id' => $a->client_id,
            'barber_id' => $a->barber_id,
            'barber' => $a->barber?->name,
            'service_id' => $a->service_id,
            'service' => $a->service?->name,
            'duration' => $a->service?->duration,
            'starts_at' => $a->starts_at->toIso8601String(),
            'ends_at' => $a->ends_at->toIso8601String(),
            'price' => (float) $a->price,
            'income_amount' => $a->income_amount !== null ? (float) $a->income_amount : null,
            'income_recorded_at' => $a->income_recorded_at?->toIso8601String(),
            'has_income' => $a->hasRecordedIncome(),
            'status' => $a->status,
            'status_label' => $a->status_label,
            'notes' => $a->notes,
        ];
    }

    private function barbers()
    {
        return Barber::query()
            ->where('is_active', true)
            ->with('user:id,name')
            ->get()
            ->map(fn (Barber $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'service_ids' => $b->services()->pluck('services.id')->values(),
            ]);
    }

    private function services()
    {
        return Service::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'duration', 'price']);
    }

    private function clients()
    {
        return User::query()
            ->where('role', User::ROLE_CLIENT)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);
    }
}

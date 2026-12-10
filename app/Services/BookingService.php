<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private AppointmentNotifier $notifier,
    ) {}

    /**
     * @param  array{service_id:int, barber_id:int, starts_at:string, notes?:?string, client_id?:?int, guest_name?:?string, guest_email?:?string, guest_phone?:?string}  $data
     */
    public function book(array $data, ?User $actor = null): Appointment
    {
        $appointment = DB::transaction(function () use ($data, $actor) {
            $service = Service::query()->where('is_active', true)->findOrFail($data['service_id']);
            $barber = Barber::query()->active()->findOrFail($data['barber_id']);

            $offers = $barber->services()->where('services.id', $service->id)->exists();

            if (! $offers) {
                throw ValidationException::withMessages([
                    'service_id' => 'El barbero seleccionado no ofrece este servicio.',
                ]);
            }

            $start = Carbon::parse($data['starts_at']);
            $maxDays = (int) Setting::get('max_days_ahead', '60');

            if ($start->isPast()) {
                throw ValidationException::withMessages([
                    'starts_at' => 'No puedes reservar en el pasado.',
                ]);
            }

            if ($start->gt(now()->addDays($maxDays))) {
                throw ValidationException::withMessages([
                    'starts_at' => "Solo puedes reservar hasta {$maxDays} días de anticipación.",
                ]);
            }

            if (! $this->availability->isSlotAvailable($barber, $service, $start)) {
                throw ValidationException::withMessages([
                    'starts_at' => 'El horario seleccionado ya no está disponible.',
                ]);
            }

            $clientUser = null;
            if (! empty($data['guest_email'])) {
                $clientUser = User::query()
                    ->where('email', $data['guest_email'])
                    ->where('role', User::ROLE_CLIENT)
                    ->first();
            }

            $autoConfirm = Setting::get('auto_confirm', '1') === '1';
            $isStaffBooking = $actor && $actor->hasRole(User::ROLE_ADMIN, User::ROLE_BARBER);

            return Appointment::create([
                'code' => Appointment::generateCode(),
                'client_id' => $data['client_id'] ?? $clientUser?->id,
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'guest_name' => $data['guest_name'] ?? null,
                'guest_email' => $data['guest_email'] ?? null,
                'guest_phone' => $data['guest_phone'] ?? null,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes((int) $service->duration),
                'price' => $service->price,
                'status' => ($autoConfirm || $isStaffBooking) ? Appointment::STATUS_CONFIRMED : Appointment::STATUS_PENDING,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor?->id,
                'whatsapp_reminder_opt_in_at' => ! empty($data['whatsapp_reminder_opt_in']) ? now() : null,
            ]);
        });

        $appointment->load(['client', 'barber.user', 'service']);
        $this->notifier->booked($appointment);

        return $appointment;
    }

    public function reschedule(Appointment $appointment, Carbon $start): Appointment
    {
        DB::transaction(function () use ($appointment, $start) {
            $service = $appointment->service;
            $barber = $appointment->barber;
            $maxDays = (int) Setting::get('max_days_ahead', '60');

            if ($start->isPast()) {
                throw ValidationException::withMessages([
                    'starts_at' => 'No puedes reprogramar en el pasado.',
                ]);
            }

            if ($start->gt(now()->addDays($maxDays))) {
                throw ValidationException::withMessages([
                    'starts_at' => "Solo puedes reprogramar hasta {$maxDays} días de anticipación.",
                ]);
            }

            if (! $this->availability->hasScheduleFor($barber, $start)) {
                throw ValidationException::withMessages([
                    'starts_at' => 'El barbero no tiene un horario laboral configurado para ese día. Configura su disponibilidad antes de aprobar el cambio.',
                ]);
            }

            if (! $this->availability->isSlotAvailable($barber, $service, $start, $appointment)) {
                throw ValidationException::withMessages([
                    'starts_at' => 'El horario solicitado está fuera del horario laboral o no está disponible por otra cita, bloqueo o tiempo mínimo de anticipación.',
                ]);
            }

            $appointment->update([
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes((int) $service->duration),
                'reminded_at' => null,
            ]);
        });

        $appointment->refresh()->load(['client', 'barber.user', 'service']);
        $this->notifier->statusChanged($appointment, 'reprogramada');

        return $appointment;
    }
}

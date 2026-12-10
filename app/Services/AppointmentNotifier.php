<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentBookedNotification;
use App\Notifications\AppointmentStatusNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class AppointmentNotifier
{
    public function __construct(private WhatsAppService $whatsapp) {}

    public function booked(Appointment $appointment): void
    {
        $appointment->loadMissing(['client', 'barber.user', 'service']);

        $recipients = collect()
            ->push($appointment->client)
            ->push($appointment->barber?->user)
            ->merge(
                User::query()->where('role', User::ROLE_ADMIN)->where('is_active', true)->get()
            )
            ->filter()
            ->unique('id')
            ->values();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new AppointmentBookedNotification($appointment));
        }

        $this->logWhatsApp($appointment);
    }

    public function statusChanged(Appointment $appointment, string $event): void
    {
        $appointment->loadMissing(['client', 'barber.user', 'service']);

        $recipients = collect()
            ->push($appointment->client)
            ->push($appointment->barber?->user)
            ->filter()
            ->unique('id')
            ->values();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new AppointmentStatusNotification($appointment, $event));
        }

        $this->logWhatsApp($appointment, $event);
    }

    private function logWhatsApp(Appointment $appointment, string $type = 'confirmation'): void
    {
        $link = $this->whatsapp->appointmentLink($appointment, $type === 'cancelled' ? 'cancellation' : $type);

        Log::info('WhatsApp notification prepared', [
            'appointment' => $appointment->code,
            'phone' => $appointment->client_phone,
            'link' => $link,
            'message' => $this->whatsapp->appointmentMessage($appointment, $type === 'cancelled' ? 'cancellation' : $type),
        ]);
    }
}

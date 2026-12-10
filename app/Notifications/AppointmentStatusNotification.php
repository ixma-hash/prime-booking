<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentStatusNotification extends Notification
{
    use Queueable;

    public function __construct(public Appointment $appointment, public string $event) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'appointment_status',
            'appointment_id' => $this->appointment->id,
            'code' => $this->appointment->code,
            'title' => 'Actualización de cita',
            'message' => sprintf(
                '%s · %s con %s el %s a las %s',
                $this->appointment->code,
                $this->appointment->service?->name,
                $this->appointment->barber?->name,
                $this->appointment->starts_at->format('d/m/Y'),
                $this->appointment->starts_at->format('H:i'),
            ),
            'event' => $this->event,
            'status' => $this->appointment->status,
            'starts_at' => $this->appointment->starts_at->toIso8601String(),
        ];
    }
}

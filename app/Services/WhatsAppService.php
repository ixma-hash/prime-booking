<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Setting;

class WhatsAppService
{
    public function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return $digits ?: null;
    }

    public function link(?string $phone, string $message): ?string
    {
        $number = $this->normalize($phone) ?? $this->normalize(Setting::get('whatsapp_number'));

        if (! $number) {
            return null;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    public function appointmentMessage(Appointment $appointment, string $type = 'confirmation'): string
    {
        $business = Setting::get('business_name', 'Prime Booking');
        $barber = $appointment->barber?->name ?? 'tu barbero';
        $service = $appointment->service?->name ?? 'servicio';
        $date = $appointment->starts_at->translatedFormat('l d \d\e F \d\e Y');
        $time = $appointment->starts_at->format('H:i');

        return match ($type) {
            'cancellation' => "Hola {$appointment->client_name}, tu cita {$appointment->code} en {$business} del {$date} a las {$time} ha sido cancelada.",
            'reminder' => "Recordatorio de {$business}: tienes una cita de {$service} con {$barber} el {$date} a las {$time}.",
            default => "Hola {$appointment->client_name}, tu cita en {$business} está confirmada. Servicio: {$service} con {$barber}. Fecha: {$date} a las {$time}. Código: {$appointment->code}.",
        };
    }

    public function appointmentLink(Appointment $appointment, string $type = 'confirmation'): ?string
    {
        return $this->link($appointment->client_phone, $this->appointmentMessage($appointment, $type));
    }
}

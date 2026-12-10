<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppCloudApiService
{
    public function isConfigured(): bool
    {
        return filled(config('services.whatsapp_cloud.access_token'))
            && filled(config('services.whatsapp_cloud.phone_number_id'))
            && filled(config('services.whatsapp_cloud.api_version'))
            && filled(config('services.whatsapp_cloud.reminder_template'))
            && filled(config('services.whatsapp_cloud.reminder_language'));
    }

    /**
     * @throws ConnectionException
     */
    public function sendAppointmentReminder(Appointment $appointment): bool
    {
        $appointment->loadMissing(['client', 'service', 'barber.user']);

        $phone = preg_replace('/\D+/', '', (string) $appointment->client_phone);

        if ($phone === '') {
            Log::warning('WhatsApp appointment reminder skipped: client has no phone number.', [
                'appointment' => $appointment->code,
            ]);

            return false;
        }

        $version = config('services.whatsapp_cloud.api_version');
        $phoneNumberId = config('services.whatsapp_cloud.phone_number_id');
        $template = [
            'name' => config('services.whatsapp_cloud.reminder_template'),
            'language' => [
                'code' => str_replace('-', '_', config('services.whatsapp_cloud.reminder_language')),
            ],
        ];

        $response = Http::acceptJson()
            ->withToken(config('services.whatsapp_cloud.access_token'))
            ->timeout(15)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $phone,
                'type' => 'template',
                'template' => $template,
            ]);

        if (! $response->successful()) {
            Log::error('WhatsApp appointment reminder was rejected by the provider.', [
                'appointment' => $appointment->code,
                'http_status' => $response->status(),
                'provider_error_code' => $response->json('error.code'),
            ]);

            return false;
        }

        Log::info('WhatsApp appointment reminder sent.', [
            'appointment' => $appointment->code,
        ]);

        return true;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Send opted-in WhatsApp reminders shortly before appointments';

    public function handle(WhatsAppCloudApiService $whatsapp): int
    {
        if (! $whatsapp->isConfigured()) {
            $this->error('Configura WHATSAPP_CLOUD_API_TOKEN, WHATSAPP_PHONE_NUMBER_ID y la plantilla aprobada antes de enviar recordatorios.');

            return self::FAILURE;
        }

        $now = now();
        $appointments = Appointment::query()
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->whereBetween('starts_at', [
                $now->copy()->addMinutes(4),
                $now->copy()->addMinutes(5),
            ])
            ->whereNull('reminded_at')
            ->whereNotNull('whatsapp_reminder_opt_in_at')
            ->with(['client', 'service', 'barber.user'])
            ->orderBy('starts_at')
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($appointments as $appointment) {
            try {
                if (! $whatsapp->sendAppointmentReminder($appointment)) {
                    $failed++;
                    $this->warn("No se pudo enviar el recordatorio de {$appointment->code}; se reintentará mientras siga en ventana.");

                    continue;
                }
            } catch (ConnectionException $exception) {
                Log::error('WhatsApp appointment reminder connection failed.', [
                    'appointment' => $appointment->code,
                    'exception' => $exception::class,
                ]);
                $failed++;
                $this->error("Falló la conexión de WhatsApp para {$appointment->code}; se reintentará mientras siga en ventana.");

                continue;
            }

            $appointment->forceFill(['reminded_at' => now()])->save();
            $sent++;
        }

        $this->info("Recordatorios enviados: {$sent}. Fallidos: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}

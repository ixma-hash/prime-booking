<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Setting;
use Illuminate\Console\Command;

class CompleteFinishedAppointments extends Command
{
    protected $signature = 'appointments:complete-finished';

    protected $description = 'Mark confirmed appointments as completed once their end time has passed';

    public function handle(): int
    {
        if (Setting::get('auto_complete', '1') !== '1') {
            $this->info('El completado automático está desactivado.');

            return self::SUCCESS;
        }

        $now = now();
        $completed = 0;

        Appointment::query()
            ->where('status', Appointment::STATUS_CONFIRMED)
            ->where('ends_at', '<=', $now)
            ->chunkById(100, function ($appointments) use (&$completed) {
                foreach ($appointments as $appointment) {
                    $appointment->forceFill([
                        'status' => Appointment::STATUS_COMPLETED,
                        'completed_at' => $appointment->ends_at,
                    ])->save();

                    $completed++;
                }
            });

        $this->info("Citas completadas automáticamente: {$completed}.");

        return self::SUCCESS;
    }
}

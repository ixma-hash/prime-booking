<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function hasScheduleFor(Barber $barber, Carbon $date): bool
    {
        return $barber->schedules()
            ->where('weekday', $date->dayOfWeek)
            ->where('is_active', true)
            ->exists();
    }

    public function slotsFor(Barber $barber, Service $service, Carbon $date): array
    {
        $date = $date->copy()->startOfDay();
        $weekday = (int) $date->dayOfWeek;
        $slotInterval = max(5, (int) ($barber->slot_interval ?: 15));
        $duration = (int) $service->duration;

        $schedules = $barber->schedules()
            ->where('weekday', $weekday)
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $date->copy()->endOfDay();

        $timeOffs = $barber->timeOffs()
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get();

        $appointments = $barber->appointments()
            ->active()
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get();

        $minStart = now()->addMinutes((int) Setting::get('booking_lead_minutes', '60'));
        $slots = [];

        foreach ($schedules as $schedule) {
            $blockStart = $date->copy()->setTimeFromTimeString($schedule->start_time);
            $blockEnd = $date->copy()->setTimeFromTimeString($schedule->end_time);

            if ($blockEnd->lessThanOrEqualTo($blockStart)) {
                continue;
            }

            for ($start = $blockStart->copy(); $start->copy()->addMinutes($duration)->lessThanOrEqualTo($blockEnd); $start->addMinutes($slotInterval)) {
                if ($start->lessThan($minStart)) {
                    continue;
                }

                $end = $start->copy()->addMinutes($duration);

                if ($this->overlaps($start, $end, $timeOffs)) {
                    continue;
                }

                if ($this->overlaps($start, $end, $appointments)) {
                    continue;
                }

                $slots[] = $start->format('H:i');
            }
        }

        $slots = array_values(array_unique($slots));
        sort($slots);

        return $slots;
    }

    public function isSlotAvailable(Barber $barber, Service $service, Carbon $start, ?Appointment $except = null): bool
    {
        $start = $start->copy()->seconds(0);
        $end = $start->copy()->addMinutes((int) $service->duration);

        if ($start->isPast()) {
            return false;
        }

        if ($start->lt(now()->addMinutes((int) Setting::get('booking_lead_minutes', '60')))) {
            return false;
        }

        $weekday = (int) $start->dayOfWeek;
        $schedules = $barber->schedules()
            ->where('weekday', $weekday)
            ->where('is_active', true)
            ->get();

        $withinSchedule = $schedules->contains(function ($schedule) use ($start, $end) {
            $blockStart = $start->copy()->setTimeFromTimeString($schedule->start_time);
            $blockEnd = $start->copy()->setTimeFromTimeString($schedule->end_time);

            return $start->greaterThanOrEqualTo($blockStart) && $end->lessThanOrEqualTo($blockEnd);
        });

        if (! $withinSchedule) {
            return false;
        }

        $timeOffs = $barber->timeOffs()
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->get();

        if ($this->overlaps($start, $end, $timeOffs)) {
            return false;
        }

        $appointments = $barber->appointments()
            ->active()
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->get();

        return ! $this->overlaps($start, $end, $appointments);
    }

    private function overlaps(Carbon $start, Carbon $end, Collection $items): bool
    {
        foreach ($items as $item) {
            if ($start->lt($item->ends_at) && $end->gt($item->starts_at)) {
                return true;
            }
        }

        return false;
    }
}

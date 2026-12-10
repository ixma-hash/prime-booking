<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function create(Request $request): Response
    {
        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'description', 'duration', 'price']);

        $barbers = Barber::query()
            ->active()
            ->with(['user:id,name,avatar_color', 'services:id'])
            ->get()
            ->map(fn (Barber $barber) => [
                'id' => $barber->id,
                'name' => $barber->name,
                'specialty' => $barber->specialty,
                'bio' => $barber->bio,
                'avatar_color' => $barber->avatar_color,
                'service_ids' => $barber->services->pluck('id')->values(),
            ]);

        $user = $request->user();

        return Inertia::render('Public/Book', [
            'services' => $services,
            'barbers' => $barbers,
            'preselect' => [
                'service' => $request->integer('service') ?: null,
                'barber' => $request->integer('barber') ?: null,
            ],
            'client' => $user ? [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'favorite_barber_id' => $user->favorite_barber_id,
            ] : null,
            'limits' => [
                'max_days_ahead' => (int) Setting::get('max_days_ahead', '60'),
                'lead_minutes' => (int) Setting::get('booking_lead_minutes', '60'),
            ],
            'business' => [
                'name' => Setting::get('business_name'),
                'address' => Setting::get('business_address'),
                'phone' => Setting::get('business_phone'),
                'whatsapp' => Setting::get('whatsapp_number'),
            ],
        ]);
    }

    public function availability(Request $request, AvailabilityService $availability): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'barber_id' => ['required', 'integer', Rule::exists('barbers', 'id')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $service = Service::findOrFail($validated['service_id']);
        $barber = Barber::active()->findOrFail($validated['barber_id']);

        if (! $barber->services()->where('services.id', $service->id)->exists()) {
            return response()->json(['slots' => [], 'message' => 'El barbero no ofrece este servicio.']);
        }

        $date = Carbon::createFromFormat('Y-m-d', $validated['date']);

        return response()->json([
            'slots' => $availability->slotsFor($barber, $service, $date),
            'duration' => $service->duration,
        ]);
    }

    public function store(Request $request, BookingService $booking): RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'barber_id' => ['required', 'integer', Rule::exists('barbers', 'id')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
            'whatsapp_reminder_opt_in' => ['sometimes', 'boolean'],
        ];

        if (! $user || ! $user->isClient()) {
            $rules['guest_name'] = ['required', 'string', 'max:120'];
            $rules['guest_email'] = ['required', 'email', 'max:180'];
            $rules['guest_phone'] = ['required', 'string', 'max:30'];
        } else {
            $rules['guest_name'] = ['nullable', 'string', 'max:120'];
            $rules['guest_email'] = ['nullable', 'email', 'max:180'];
            $rules['guest_phone'] = ['nullable', 'string', 'max:30'];
        }

        $validated = $request->validate($rules);

        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $validated['date'].' '.$validated['time']);

        $payload = [
            'service_id' => $validated['service_id'],
            'barber_id' => $validated['barber_id'],
            'starts_at' => $startsAt->toDateTimeString(),
            'notes' => $validated['notes'] ?? null,
            'guest_name' => $validated['guest_name'] ?? null,
            'guest_email' => $validated['guest_email'] ?? null,
            'guest_phone' => $validated['guest_phone'] ?? null,
            'whatsapp_reminder_opt_in' => (bool) ($validated['whatsapp_reminder_opt_in'] ?? false),
        ];

        if ($user && $user->isClient()) {
            $payload['client_id'] = $user->id;
            $payload['guest_email'] = $validated['guest_email'] ?? $user->email;
        }

        $appointment = $booking->book($payload, $user);

        return redirect()->route('booking.confirmation', $appointment->code);
    }

    public function confirmation(string $code, WhatsAppService $whatsapp): Response
    {
        $appointment = Appointment::query()
            ->where('code', $code)
            ->with(['barber.user:id,name', 'service:id,name,duration,price'])
            ->firstOrFail();

        return Inertia::render('Public/Confirmation', [
            'appointment' => [
                'code' => $appointment->code,
                'client_name' => $appointment->client_name,
                'barber' => $appointment->barber?->name,
                'service' => $appointment->service?->name,
                'duration' => $appointment->service?->duration,
                'price' => (float) $appointment->price,
                'starts_at' => $appointment->starts_at->toIso8601String(),
                'status' => $appointment->status,
                'status_label' => $appointment->status_label,
                'whatsapp_link' => $whatsapp->appointmentLink($appointment),
            ],
            'business' => [
                'name' => Setting::get('business_name'),
                'address' => Setting::get('business_address'),
                'phone' => Setting::get('business_phone'),
            ],
        ]);
    }
}

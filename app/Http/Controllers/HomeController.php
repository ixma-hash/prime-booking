<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Service;
use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Public/Home', [
            'services' => Service::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'description', 'duration', 'price']),
            'barbers' => Barber::query()
                ->active()
                ->with(['user:id,name,avatar_color', 'services:id,name'])
                ->get()
                ->map(fn (Barber $barber) => [
                    'id' => $barber->id,
                    'name' => $barber->name,
                    'bio' => $barber->bio,
                    'specialty' => $barber->specialty,
                    'avatar_color' => $barber->avatar_color,
                    'services' => $barber->services->map(fn ($s) => $s->name)->values(),
                ]),
            'business' => [
                'name' => Setting::get('business_name'),
                'tagline' => Setting::get('business_tagline'),
                'address' => Setting::get('business_address'),
                'phone' => Setting::get('business_phone'),
                'whatsapp' => Setting::get('whatsapp_number'),
            ],
        ]);
    }
}

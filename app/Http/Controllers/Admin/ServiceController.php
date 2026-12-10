<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Services', [
            'services' => Service::query()
                ->withCount(['appointments', 'barbers'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateService($request);

        Service::create($validated + ['is_active' => $validated['is_active'] ?? true]);

        return back()->with('success', 'Servicio creado.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $this->validateService($request, $service);

        $service->update($validated);

        return back()->with('success', 'Servicio actualizado.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        if ($service->appointments()->exists()) {
            $service->update(['is_active' => false]);

            return back()->with('success', 'El servicio tiene citas registradas; se desactivó para conservar el historial.');
        }

        $service->delete();

        return back()->with('success', 'Servicio eliminado.');
    }

    private function validateService(Request $request, ?Service $service = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:services,name'.($service ? ','.$service->id : '')],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration' => ['required', 'integer', 'between:5,480'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}

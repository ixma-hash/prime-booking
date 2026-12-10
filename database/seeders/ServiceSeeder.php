<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name' => 'Corte clásico', 'description' => 'Corte a tijera y máquina con acabado profesional.', 'duration' => 30, 'price' => 250, 'sort_order' => 1],
            ['name' => 'Corte + barba', 'description' => 'Corte completo más perfilado y arreglo de barba.', 'duration' => 45, 'price' => 380, 'sort_order' => 2],
            ['name' => 'Arreglo de barba', 'description' => 'Perfilado, recorte y aceites para barba.', 'duration' => 20, 'price' => 150, 'sort_order' => 3],
            ['name' => 'Afeitado clásico', 'description' => 'Afeitado tradicional con navaja y toalla caliente.', 'duration' => 30, 'price' => 200, 'sort_order' => 4],
            ['name' => 'Corte niño', 'description' => 'Corte para los más pequeños de la casa.', 'duration' => 25, 'price' => 200, 'sort_order' => 5],
            ['name' => 'Coloración', 'description' => 'Aplicación de color y tratamiento.', 'duration' => 60, 'price' => 600, 'sort_order' => 6],
        ];

        foreach ($services as $service) {
            Service::query()->updateOrCreate(['name' => $service['name']], $service + ['is_active' => true]);
        }
    }
}

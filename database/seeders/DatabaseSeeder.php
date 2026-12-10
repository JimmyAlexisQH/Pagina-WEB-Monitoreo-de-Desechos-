<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Report;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = 'DemoEco2026!';
        $citizen = User::updateOrCreate(['email' => 'ciudadano@ecoalerta.test'], [
            'name' => 'Ciudadano Demo', 'role' => 'citizen', 'password' => $password,
        ]);
        $staff = User::updateOrCreate(['email' => 'personal@ecoalerta.test'], [
            'name' => 'Personal Ambiental Demo', 'role' => 'environmental_staff', 'password' => $password,
        ]);
        $admin = User::updateOrCreate(['email' => 'admin@ecoalerta.test'], [
            'name' => 'Administración Demo', 'role' => 'admin', 'password' => $password,
        ]);

        $categories = collect([
            ['name' => 'Residuos sólidos', 'description' => 'Categoría ficticia de demostración.'],
            ['name' => 'Agua', 'description' => 'Categoría ficticia de demostración.'],
            ['name' => 'Aire', 'description' => 'Categoría ficticia de demostración.'],
            ['name' => 'Flora y fauna', 'description' => 'Categoría ficticia de demostración.'],
        ])->mapWithKeys(fn (array $category) => [
            $category['name'] => Category::updateOrCreate(['name' => $category['name']], ['description' => $category['description']]),
        ]);

        $report = Report::firstOrCreate(
            ['title' => 'Ejemplo ficticio: residuos en espacio público'],
            [
                'citizen_id' => $citizen->id,
                'category_id' => $categories['Residuos sólidos']->id,
                'assigned_to' => $staff->id,
                'description' => 'Registro de ejemplo con datos inventados para demostrar el flujo. No corresponde a un incidente real.',
                'status' => 'assigned',
                'location_label' => 'Zona de demostración — Urubamba',
                'latitude' => -13.3050,
                'longitude' => -72.1160,
            ],
        );
        $report->history()->firstOrCreate(['status' => 'received'], [
            'user_id' => $citizen->id, 'note' => 'Reporte ficticio de demostración.', 'created_at' => now()->subDay(),
        ]);
        $report->history()->firstOrCreate(['status' => 'assigned'], [
            'user_id' => $admin->id, 'note' => 'Asignación ficticia de demostración.', 'created_at' => now(),
        ]);
    }
}

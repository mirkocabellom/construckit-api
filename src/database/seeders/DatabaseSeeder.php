<?php

namespace Database\Seeders;

use App\Models\CargaCombustible;
use App\Models\Equipo;
use App\Models\Mantencion;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'operaciones@construckit.test'],
            [
                'name' => 'Usuario de Pruebas',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $equipment = [
            [
                'codigo' => 'EXC-001',
                'nombre' => 'Excavadora CAT 320',
                'tipo' => 'excavadora',
                'marca' => 'Caterpillar',
                'modelo' => '320 GC',
                'anio' => 2022,
                'horometro_actual' => 1842.5,
                'intervalo_mantencion_horas' => 250,
                'ultimo_horometro_mantencion' => 1750,
                'estado' => 'operativo',
            ],
            [
                'codigo' => 'CAM-001',
                'nombre' => 'Camión tolva Volvo',
                'tipo' => 'camion_tolva',
                'marca' => 'Volvo',
                'modelo' => 'FMX 460',
                'anio' => 2021,
                'horometro_actual' => 3260.0,
                'intervalo_mantencion_horas' => 500,
                'ultimo_horometro_mantencion' => 3000,
                'estado' => 'operativo',
            ],
            [
                'codigo' => 'GEN-001',
                'nombre' => 'Generador de obra',
                'tipo' => 'generador',
                'marca' => 'Cummins',
                'modelo' => 'C110D5',
                'anio' => 2023,
                'horometro_actual' => 615.2,
                'intervalo_mantencion_horas' => 250,
                'ultimo_horometro_mantencion' => 500,
                'estado' => 'operativo',
            ],
        ];

        foreach ($equipment as $attributes) {
            $equipo = Equipo::updateOrCreate(
                ['codigo' => $attributes['codigo']],
                $attributes,
            );

            $fuelLoads = match ($equipo->codigo) {
                'EXC-001' => [
                    ['fecha_carga' => '2026-12-20 08:00:00', 'litros' => 180.50, 'costo_total' => 198550.00, 'horometro_registro' => 1825.0, 'observaciones' => 'Carga de turno mañana'],
                    ['fecha_carga' => '2026-12-24 08:15:00', 'litros' => 165.00, 'costo_total' => 181500.00, 'horometro_registro' => 1842.5, 'observaciones' => 'Carga para continuidad de faena'],
                ],
                'CAM-001' => [
                    ['fecha_carga' => '2026-12-21 07:30:00', 'litros' => 240.00, 'costo_total' => 264000.00, 'horometro_registro' => 3248.0, 'observaciones' => 'Carga antes de despacho'],
                ],
                default => [
                    ['fecha_carga' => '2026-12-22 09:00:00', 'litros' => 75.00, 'costo_total' => 82500.00, 'horometro_registro' => 610.0, 'observaciones' => 'Carga del generador'],
                ],
            };

            foreach ($fuelLoads as $fuelLoad) {
                CargaCombustible::updateOrCreate(
                    [
                        'equipo_id' => $equipo->id,
                        'fecha_carga' => $fuelLoad['fecha_carga'],
                    ],
                    [...$fuelLoad, 'user_id' => $user->id],
                );
            }

            $maintenance = match ($equipo->codigo) {
                'EXC-001' => [
                    'tipo' => 'preventiva',
                    'estado' => 'programada',
                    'horometro_programado' => 2000.0,
                    'fecha_programada' => '2027-01-15 09:00:00',
                    'detalle' => 'Cambio de filtros y revisión de sistema hidráulico.',
                ],
                'CAM-001' => [
                    'tipo' => 'preventiva',
                    'estado' => 'programada',
                    'horometro_programado' => 3500.0,
                    'fecha_programada' => '2027-02-10 09:00:00',
                    'detalle' => 'Inspección de frenos y cambio de aceite.',
                ],
                default => [
                    'tipo' => 'preventiva',
                    'estado' => 'programada',
                    'horometro_programado' => 750.0,
                    'fecha_programada' => '2027-01-20 09:00:00',
                    'detalle' => 'Cambio de aceite y revisión general del generador.',
                ],
            };

            Mantencion::updateOrCreate(
                [
                    'equipo_id' => $equipo->id,
                    'tipo' => $maintenance['tipo'],
                    'horometro_programado' => $maintenance['horometro_programado'],
                ],
                $maintenance,
            );
        }
    }
}

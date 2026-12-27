<?php

namespace App\Http\Controllers;

use App\Http\Resources\EquipoResource;
use App\Models\CargaCombustible;
use App\Models\Equipo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FlotaResumenController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $equipos = Equipo::query()->orderBy('id')->get();
        $recursosEquipos = $equipos->map(
            fn (Equipo $equipo): array => (new EquipoResource($equipo))->resolve($request),
        );
        $equiposProximos = $recursosEquipos->where('alerta_mantencion', 'proxima')->values();
        $equiposVencidos = $recursosEquipos->where('alerta_mantencion', 'vencida')->values();

        return response()->json([
            'data' => [
                'total_equipos' => $equipos->count(),
                'equipos_por_estado' => $equipos->countBy('estado')->sortKeys(),
                'combustible' => [
                    'total_cargas' => CargaCombustible::query()->count(),
                    'litros_acumulados' => round((float) CargaCombustible::query()->sum('litros'), 2),
                    'costo_acumulado' => round((float) CargaCombustible::query()->sum('costo_total'), 2),
                ],
                'alertas_mantencion' => [
                    'proxima' => [
                        'total' => $equiposProximos->count(),
                        'equipos' => $equiposProximos,
                    ],
                    'vencida' => [
                        'total' => $equiposVencidos->count(),
                        'equipos' => $equiposVencidos,
                    ],
                ],
            ],
        ]);
    }
}

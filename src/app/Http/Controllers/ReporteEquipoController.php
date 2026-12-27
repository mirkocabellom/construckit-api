<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReporteEquipoRequest;
use App\Http\Resources\EquipoResource;
use App\Models\Equipo;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class ReporteEquipoController extends Controller
{
    public function show(ReporteEquipoRequest $request, Equipo $equipo): JsonResponse
    {
        $filters = $request->validated();
        $desde = Carbon::parse($filters['desde'])->startOfDay();
        $hasta = Carbon::parse($filters['hasta'])->endOfDay();
        $cargas = $equipo->cargasCombustible()
            ->where('fecha_carga', '<=', $hasta)
            ->orderBy('horometro_registro')
            ->orderBy('id')
            ->get();
        $litrosPeriodo = 0.0;
        $horasOperacionPeriodo = 0.0;
        $litrosConIntervalo = 0.0;
        $costoCombustible = 0.0;
        $horometroAnterior = null;

        foreach ($cargas as $carga) {
            $horometroActual = (float) $carga->horometro_registro;
            $estaEnPeriodo = $carga->fecha_carga->greaterThanOrEqualTo($desde)
                && $carga->fecha_carga->lessThanOrEqualTo($hasta);

            if ($estaEnPeriodo) {
                $litrosPeriodo += (float) $carga->litros;
                $costoCombustible += (float) ($carga->costo_total ?? 0);

                if ($horometroAnterior !== null && $horometroActual > $horometroAnterior) {
                    $litrosConIntervalo += (float) $carga->litros;
                    $horasOperacionPeriodo += $horometroActual - $horometroAnterior;
                }
            }

            if ($horometroAnterior === null || $horometroActual > $horometroAnterior) {
                $horometroAnterior = $horometroActual;
            }
        }

        $costoMantenciones = $equipo->mantenciones()
            ->whereRaw(
                'COALESCE(fecha_realizada, fecha_programada, created_at) BETWEEN ? AND ?',
                [$desde->toDateTimeString(), $hasta->toDateTimeString()],
            )
            ->sum('costo');

        return response()->json([
            'data' => [
                'equipo' => (new EquipoResource($equipo))->resolve($request),
                'periodo' => [
                    'desde' => $desde->toDateString(),
                    'hasta' => $hasta->toDateString(),
                ],
                'litros_totales' => round($litrosPeriodo, 2),
                'gasto_combustible_clp' => round($costoCombustible, 2),
                'gasto_mantenciones_clp' => round((float) $costoMantenciones, 2),
                'rendimiento_promedio_l_h' => $horasOperacionPeriodo > 0
                    ? round($litrosConIntervalo / $horasOperacionPeriodo, 2)
                    : null,
            ],
        ]);
    }
}

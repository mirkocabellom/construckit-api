<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCargaCombustibleRequest;
use App\Http\Resources\CargaCombustibleResource;
use App\Models\CargaCombustible;
use App\Models\Equipo;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CargaCombustibleController extends Controller
{
    public function store(StoreCargaCombustibleRequest $request, Equipo $equipo): JsonResponse
    {
        $attributes = $request->validated();
        $userId = $request->user()->getKey();

        /** @var array{0: CargaCombustible, 1: float|null} $result */
        $result = DB::transaction(function () use ($attributes, $equipo, $userId): array {
            $lockedEquipo = Equipo::query()
                ->lockForUpdate()
                ->find($equipo->getKey());

            if ($lockedEquipo === null) {
                throw (new ModelNotFoundException)->setModel(Equipo::class, [$equipo->getKey()]);
            }

            $horometro = (float) $attributes['horometro_registro'];
            if ($horometro < (float) $lockedEquipo->horometro_actual) {
                throw ValidationException::withMessages([
                    'horometro_registro' => [
                        'El horómetro de la carga no puede ser menor que el horómetro actual del equipo.',
                    ],
                ]);
            }

            $cargaAnterior = $lockedEquipo->cargasCombustible()
                ->where('horometro_registro', '<', $horometro)
                ->orderByDesc('horometro_registro')
                ->first();

            $consumoLitrosHora = null;
            if ($cargaAnterior !== null) {
                $deltaHoras = $horometro - (float) $cargaAnterior->horometro_registro;
                if ($deltaHoras > 0) {
                    $consumoLitrosHora = round((float) $attributes['litros'] / $deltaHoras, 2);
                }
            }

            $carga = $lockedEquipo->cargasCombustible()->create([
                ...$attributes,
                'user_id' => $userId,
            ]);

            $lockedEquipo->horometro_actual = $horometro;
            $lockedEquipo->save();

            $horasDesdeUltimaMantencion = $horometro - (float) $lockedEquipo->ultimo_horometro_mantencion;
            $horasRestantes = (float) $lockedEquipo->intervalo_mantencion_horas - $horasDesdeUltimaMantencion;
            $alerta = match (true) {
                $horasRestantes <= 0 => 'vencida',
                $horasRestantes <= 20 => 'proxima',
                default => 'ok',
            };

            if ($alerta !== 'ok') {
                $mantencionAbierta = $lockedEquipo->mantenciones()
                    ->where('tipo', 'preventiva')
                    ->whereIn('estado', ['programada', 'en_proceso'])
                    ->exists();

                if (! $mantencionAbierta) {
                    $lockedEquipo->mantenciones()->create([
                        'tipo' => 'preventiva',
                        'estado' => 'programada',
                        'horometro_programado' => round(
                            (float) $lockedEquipo->ultimo_horometro_mantencion
                                + (float) $lockedEquipo->intervalo_mantencion_horas,
                            1,
                        ),
                        'detalle' => 'Generada automáticamente al registrar combustible por alerta de mantenimiento preventivo.',
                    ]);
                }
            }

            return [$carga, $consumoLitrosHora];
        });

        $result[0]->setAttribute('consumo_litros_hora', $result[1]);

        return (new CargaCombustibleResource($result[0]))
            ->response()
            ->setStatusCode(201);
    }
}

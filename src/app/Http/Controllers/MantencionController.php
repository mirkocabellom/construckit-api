<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMantencionRequest;
use App\Http\Requests\UpdateMantencionRequest;
use App\Http\Resources\MantencionResource;
use App\Models\Equipo;
use App\Models\Mantencion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MantencionController extends Controller
{
    public function index(Equipo $equipo): AnonymousResourceCollection
    {
        return MantencionResource::collection(
            $equipo->mantenciones()->orderByDesc('created_at')->paginate(15),
        );
    }

    public function store(StoreMantencionRequest $request, Equipo $equipo): JsonResponse
    {
        $attributes = $request->validated();
        $mantencion = DB::transaction(function () use ($attributes, $equipo): Mantencion {
            $equipoBloqueado = Equipo::query()->lockForUpdate()->find($equipo->getKey());

            if ($equipoBloqueado === null) {
                throw (new ModelNotFoundException)->setModel(Equipo::class, [$equipo->getKey()]);
            }

            $horometroRealizado = isset($attributes['horometro_realizado'])
                ? (float) $attributes['horometro_realizado']
                : null;

            if ($horometroRealizado !== null && $horometroRealizado < (float) $equipoBloqueado->horometro_actual) {
                throw ValidationException::withMessages([
                    'horometro_realizado' => [
                        'El horómetro de la mantención no puede ser menor que el horómetro actual del equipo.',
                    ],
                ]);
            }

            $mantencion = $equipoBloqueado->mantenciones()->create($attributes);

            if ($horometroRealizado !== null && $horometroRealizado > (float) $equipoBloqueado->horometro_actual) {
                $equipoBloqueado->horometro_actual = $horometroRealizado;
                $equipoBloqueado->save();
            }

            return $mantencion;
        });

        return (new MantencionResource($mantencion))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateMantencionRequest $request, Mantencion $mantencion): MantencionResource
    {
        $attributes = $request->validated();

        $updatedMantencion = DB::transaction(function () use ($attributes, $mantencion): Mantencion {
            $lockedMantencion = Mantencion::query()
                ->lockForUpdate()
                ->find($mantencion->getKey());

            if ($lockedMantencion === null) {
                throw (new ModelNotFoundException)->setModel(Mantencion::class, [$mantencion->getKey()]);
            }

            $equipo = Equipo::query()
                ->lockForUpdate()
                ->find($lockedMantencion->equipo_id);

            if ($equipo === null) {
                throw (new ModelNotFoundException)->setModel(Equipo::class, [$lockedMantencion->equipo_id]);
            }

            $lockedMantencion->fill($attributes);

            if ($lockedMantencion->estado === 'completada') {
                $lockedMantencion->horometro_realizado ??= $equipo->horometro_actual;
                $lockedMantencion->fecha_realizada ??= now();
            }

            $horometroRealizado = $lockedMantencion->horometro_realizado;
            if ($horometroRealizado !== null && (float) $horometroRealizado < (float) $equipo->horometro_actual) {
                throw ValidationException::withMessages([
                    'horometro_realizado' => [
                        'El horómetro de la mantención no puede ser menor que el horómetro actual del equipo.',
                    ],
                ]);
            }

            if ($horometroRealizado !== null && (float) $horometroRealizado > (float) $equipo->horometro_actual) {
                $equipo->horometro_actual = $horometroRealizado;
            }

            if ($lockedMantencion->estado === 'completada') {
                $lockedMantencion->save();

                if ($lockedMantencion->tipo === 'preventiva') {
                    $equipo->ultimo_horometro_mantencion = $lockedMantencion->horometro_realizado;
                    if ($equipo->estado === 'en_mantencion') {
                        $equipo->estado = 'operativo';
                    }
                }

                if ($equipo->isDirty()) {
                    $equipo->save();
                }

                return $lockedMantencion->refresh();
            }

            $lockedMantencion->save();
            if ($equipo->isDirty()) {
                $equipo->save();
            }

            return $lockedMantencion->refresh();
        });

        return new MantencionResource($updatedMantencion);
    }
}

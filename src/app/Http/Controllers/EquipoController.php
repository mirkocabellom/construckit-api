<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexEquipoRequest;
use App\Http\Requests\StoreEquipoRequest;
use App\Http\Requests\UpdateEquipoRequest;
use App\Http\Resources\EquipoResource;
use App\Models\Equipo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EquipoController extends Controller
{
    public function index(IndexEquipoRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $equipos = Equipo::query()
            ->when($filters['estado'] ?? null, fn ($query, $estado) => $query->where('estado', $estado))
            ->when($filters['tipo'] ?? null, fn ($query, $tipo) => $query->where('tipo', $tipo));

        $search = $filters['search'] ?? $filters['q'] ?? null;
        if ($search !== null && $search !== '') {
            $equipos->where(function ($query) use ($search): void {
                $query->where('codigo', 'like', "%{$search}%")
                    ->orWhere('nombre', 'like', "%{$search}%")
                    ->orWhere('marca', 'like', "%{$search}%")
                    ->orWhere('modelo', 'like', "%{$search}%");
            });
        }

        return EquipoResource::collection(
            $equipos->orderBy('id')->paginate($filters['per_page'] ?? 15),
        );
    }

    public function requierenMantencionPreventiva(): AnonymousResourceCollection
    {
        return EquipoResource::collection(
            Equipo::query()
                ->whereRaw('horometro_actual > ultimo_horometro_mantencion + 250')
                ->orderBy('id')
                ->paginate(15),
        );
    }

    public function store(StoreEquipoRequest $request): JsonResponse
    {
        $equipo = Equipo::query()->create($request->validated());

        return (new EquipoResource($equipo))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Equipo $equipo): EquipoResource
    {
        return new EquipoResource($equipo);
    }

    public function update(UpdateEquipoRequest $request, Equipo $equipo): EquipoResource
    {
        $equipo->update($request->validated());

        return new EquipoResource($equipo->refresh());
    }

    public function destroy(Equipo $equipo): JsonResponse
    {
        $equipo->delete();

        return response()->json(['message' => 'Equipo eliminado correctamente.']);
    }
}

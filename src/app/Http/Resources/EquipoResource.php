<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $horasDesdeUltimaMantencion = round(
            (float) $this->horometro_actual - (float) $this->ultimo_horometro_mantencion,
            1,
        );
        $horasRestantesMantencion = round(
            (float) $this->intervalo_mantencion_horas - $horasDesdeUltimaMantencion,
            1,
        );

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'patente' => $this->patente,
            'nombre' => $this->nombre,
            'tipo' => $this->tipo,
            'marca' => $this->marca,
            'modelo' => $this->modelo,
            'anio' => $this->anio,
            'horometro_actual' => (float) $this->horometro_actual,
            'intervalo_mantencion_horas' => (float) $this->intervalo_mantencion_horas,
            'ultimo_horometro_mantencion' => (float) $this->ultimo_horometro_mantencion,
            'estado' => $this->estado,
            'horas_desde_ultima_mantencion' => $horasDesdeUltimaMantencion,
            'horas_restantes_mantencion' => $horasRestantesMantencion,
            'alerta_mantencion' => match (true) {
                $horasRestantesMantencion <= 0 => 'vencida',
                $horasRestantesMantencion <= 20 => 'proxima',
                default => 'ok',
            },
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

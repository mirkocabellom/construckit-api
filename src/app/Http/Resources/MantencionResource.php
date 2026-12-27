<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MantencionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'equipo_id' => $this->equipo_id,
            'tipo' => $this->tipo,
            'estado' => $this->estado,
            'horometro_programado' => $this->horometro_programado === null ? null : (float) $this->horometro_programado,
            'horometro_realizado' => $this->horometro_realizado === null ? null : (float) $this->horometro_realizado,
            'fecha_programada' => $this->fecha_programada,
            'fecha_realizada' => $this->fecha_realizada,
            'costo' => $this->costo === null ? null : (float) $this->costo,
            'detalle' => $this->detalle,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

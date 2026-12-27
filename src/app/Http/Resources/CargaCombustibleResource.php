<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CargaCombustibleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'equipo_id' => $this->equipo_id,
            'user_id' => $this->user_id,
            'fecha_carga' => $this->fecha_carga,
            'litros' => (float) $this->litros,
            'costo_total' => $this->costo_total === null ? null : (float) $this->costo_total,
            'horometro_registro' => (float) $this->horometro_registro,
            'observaciones' => $this->observaciones,
            'consumo_litros_hora' => $this->getAttribute('consumo_litros_hora'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

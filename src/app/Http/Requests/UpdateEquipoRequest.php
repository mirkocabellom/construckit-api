<?php

namespace App\Http\Requests;

use App\Models\Equipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Equipo $equipo */
        $equipo = $this->route('equipo');

        return [
            'codigo' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('equipos', 'codigo')->ignore($equipo->getKey())],
            'patente' => ['sometimes', 'nullable', 'string', 'max:20'],
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'tipo' => ['sometimes', 'required', 'string', 'max:60'],
            'marca' => ['sometimes', 'nullable', 'string', 'max:255'],
            'modelo' => ['sometimes', 'nullable', 'string', 'max:255'],
            'anio' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:65535'],
            'horometro_actual' => ['sometimes', 'numeric', 'min:0'],
            'intervalo_mantencion_horas' => ['sometimes', 'numeric', 'gt:0'],
            'ultimo_horometro_mantencion' => ['sometimes', 'numeric', 'min:0'],
            'estado' => ['sometimes', Rule::in(['operativo', 'en_mantencion', 'fuera_de_servicio'])],
        ];
    }
}

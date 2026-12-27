<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:50', Rule::unique('equipos', 'codigo')],
            'patente' => ['nullable', 'string', 'max:20'],
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'string', 'max:60'],
            'marca' => ['nullable', 'string', 'max:255'],
            'modelo' => ['nullable', 'string', 'max:255'],
            'anio' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'horometro_actual' => ['sometimes', 'numeric', 'min:0'],
            'intervalo_mantencion_horas' => ['sometimes', 'numeric', 'gt:0'],
            'ultimo_horometro_mantencion' => ['sometimes', 'numeric', 'min:0'],
            'estado' => ['sometimes', Rule::in(['operativo', 'en_mantencion', 'fuera_de_servicio'])],
        ];
    }
}

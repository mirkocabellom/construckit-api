<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMantencionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'tipo' => ['sometimes', Rule::in(['preventiva', 'correctiva'])],
            'estado' => ['sometimes', Rule::in(['programada', 'en_proceso', 'completada', 'cancelada'])],
            'horometro_programado' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'horometro_realizado' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'fecha_programada' => ['sometimes', 'nullable', 'date'],
            'fecha_realizada' => ['sometimes', 'nullable', 'date'],
            'costo' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'detalle' => ['sometimes', 'nullable', 'string'],
        ];
    }
}

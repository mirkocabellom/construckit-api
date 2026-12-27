<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMantencionRequest extends FormRequest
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
            'estado' => ['sometimes', Rule::in(['programada', 'en_proceso'])],
            'horometro_programado' => ['nullable', 'numeric', 'min:0'],
            'horometro_realizado' => ['nullable', 'numeric', 'min:0'],
            'fecha_programada' => ['nullable', 'date'],
            'costo' => ['nullable', 'numeric', 'min:0'],
            'detalle' => ['nullable', 'string'],
        ];
    }
}

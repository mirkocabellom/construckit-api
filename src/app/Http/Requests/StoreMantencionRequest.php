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
            'tipo' => ['required', Rule::in(['preventiva', 'correctiva'])],
            'estado' => ['sometimes', Rule::in(['programada', 'en_proceso'])],
            'horometro_programado' => ['required', 'numeric', 'min:0'],
            'horometro_realizado' => ['nullable', 'numeric', 'min:0'],
            'fecha_programada' => ['required', 'date'],
            'costo' => ['required', 'numeric', 'min:0'],
            'detalle' => ['required', 'string'],
        ];
    }
}

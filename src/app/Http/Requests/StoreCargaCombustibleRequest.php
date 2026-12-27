<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCargaCombustibleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'fecha_carga' => ['required', 'date'],
            'litros' => ['required', 'numeric', 'gt:0'],
            'costo_total' => ['nullable', 'numeric', 'min:0'],
            'horometro_registro' => ['required', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string'],
        ];
    }
}

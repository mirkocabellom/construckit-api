<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipo extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'equipos';

    protected $fillable = [
        'codigo',
        'patente',
        'nombre',
        'tipo',
        'marca',
        'modelo',
        'anio',
        'horometro_actual',
        'intervalo_mantencion_horas',
        'ultimo_horometro_mantencion',
        'estado',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'horometro_actual' => 'decimal:1',
            'intervalo_mantencion_horas' => 'decimal:1',
            'ultimo_horometro_mantencion' => 'decimal:1',
            'deleted_at' => 'datetime',
        ];
    }

    /** @return HasMany<CargaCombustible, $this> */
    public function cargasCombustible(): HasMany
    {
        return $this->hasMany(CargaCombustible::class);
    }

    /** @return HasMany<Mantencion, $this> */
    public function mantenciones(): HasMany
    {
        return $this->hasMany(Mantencion::class);
    }
}

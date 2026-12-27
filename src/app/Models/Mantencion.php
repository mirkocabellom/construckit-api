<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mantencion extends Model
{
    use HasFactory;

    protected $table = 'mantenciones';

    protected $fillable = [
        'equipo_id',
        'tipo',
        'estado',
        'horometro_programado',
        'horometro_realizado',
        'fecha_programada',
        'fecha_realizada',
        'costo',
        'detalle',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'horometro_programado' => 'decimal:1',
            'horometro_realizado' => 'decimal:1',
            'fecha_programada' => 'datetime',
            'fecha_realizada' => 'datetime',
            'costo' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Equipo, $this> */
    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }
}

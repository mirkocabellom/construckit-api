<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\Mantencion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MantencionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_completing_preventive_maintenance_updates_equipment_maintenance_meter(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create([
            'estado' => 'en_mantencion',
            'horometro_actual' => 1234.5,
            'ultimo_horometro_mantencion' => 1000,
        ]);
        $mantencion = Mantencion::factory()->for($equipo)->create([
            'tipo' => 'preventiva',
            'estado' => 'en_proceso',
        ]);

        $this->withToken($token)->patchJson("/api/mantenciones/{$mantencion->id}", [
            'estado' => 'completada',
            'horometro_realizado' => 1230,
        ])->assertOk()
            ->assertJsonPath('data.estado', 'completada')
            ->assertJsonPath('data.horometro_realizado', 1230);

        $this->assertDatabaseHas('equipos', [
            'id' => $equipo->id,
            'ultimo_horometro_mantencion' => 1230.0,
            'estado' => 'operativo',
        ]);
    }

    public function test_completing_preventive_maintenance_uses_equipment_meter_when_realized_meter_is_omitted(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create([
            'estado' => 'en_mantencion',
            'horometro_actual' => 1234.5,
            'ultimo_horometro_mantencion' => 1000,
        ]);
        $mantencion = Mantencion::factory()->for($equipo)->create([
            'tipo' => 'preventiva',
            'estado' => 'en_proceso',
        ]);

        $this->withToken($token)->patchJson("/api/mantenciones/{$mantencion->id}", [
            'estado' => 'completada',
        ])->assertOk()
            ->assertJsonPath('data.horometro_realizado', 1234.5);

        $this->assertDatabaseHas('equipos', [
            'id' => $equipo->id,
            'ultimo_horometro_mantencion' => 1234.5,
            'estado' => 'operativo',
        ]);
    }

    public function test_maintenance_routes_require_a_sanctum_token(): void
    {
        $equipo = Equipo::factory()->create();

        $this->getJson("/api/equipos/{$equipo->id}/mantenciones")->assertUnauthorized();
    }
}

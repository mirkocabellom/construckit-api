<?php

namespace Tests\Feature;

use App\Models\CargaCombustible;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CargaCombustibleControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_fuel_load_updates_equipment_and_returns_hourly_consumption(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create([
            'horometro_actual' => 100,
            'ultimo_horometro_mantencion' => 0,
            'intervalo_mantencion_horas' => 250,
        ]);
        CargaCombustible::factory()->for($equipo)->create([
            'user_id' => $user->id,
            'horometro_registro' => 80,
            'litros' => 50,
        ]);

        $response = $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/cargas-combustible", [
            'fecha_carga' => '2026-12-20 08:00:00',
            'litros' => 60,
            'costo_total' => 66000,
            'horometro_registro' => 120,
            'observaciones' => 'Carga de prueba',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.equipo_id', $equipo->id)
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.consumo_litros_hora', 1.5);
        $this->assertDatabaseHas('equipos', [
            'id' => $equipo->id,
            'horometro_actual' => 120.0,
        ]);
        $this->assertDatabaseHas('cargas_combustible', [
            'equipo_id' => $equipo->id,
            'user_id' => $user->id,
            'horometro_registro' => 120.0,
        ]);
    }

    public function test_fuel_load_with_lower_horometer_returns_422_without_writes(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create(['horometro_actual' => 100]);

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/cargas-combustible", [
            'fecha_carga' => '2026-12-20 08:00:00',
            'litros' => 60,
            'costo_total' => 66000,
            'horometro_registro' => 99,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('horometro_registro');

        $this->assertDatabaseCount('cargas_combustible', 0);
        $this->assertDatabaseHas('equipos', [
            'id' => $equipo->id,
            'horometro_actual' => 100.0,
        ]);
    }

    public function test_existing_open_preventive_maintenance_prevents_duplicate_automatic_creation(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create([
            'horometro_actual' => 200,
            'ultimo_horometro_mantencion' => 0,
            'intervalo_mantencion_horas' => 250,
        ]);
        $equipo->mantenciones()->create([
            'tipo' => 'preventiva',
            'estado' => 'en_proceso',
            'horometro_programado' => 250,
        ]);

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/cargas-combustible", [
            'fecha_carga' => '2026-12-21 08:00:00',
            'litros' => 80,
            'costo_total' => 88000,
            'horometro_registro' => 235,
        ])->assertCreated();

        $this->assertDatabaseCount('mantenciones', 1);
    }

    public function test_near_maintenance_threshold_creates_one_automatic_preventive_maintenance(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create([
            'horometro_actual' => 200,
            'ultimo_horometro_mantencion' => 0,
            'intervalo_mantencion_horas' => 250,
        ]);

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/cargas-combustible", [
            'fecha_carga' => '2026-12-21 08:00:00',
            'litros' => 80,
            'costo_total' => 88000,
            'horometro_registro' => 235,
        ])->assertCreated();

        $this->assertDatabaseHas('mantenciones', [
            'equipo_id' => $equipo->id,
            'tipo' => 'preventiva',
            'estado' => 'programada',
            'horometro_programado' => 250.0,
        ]);
        $this->assertDatabaseCount('mantenciones', 1);
    }
}

<?php

namespace Tests\Feature;

use App\Models\CargaCombustible;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ReporteEquipoAndMantencionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_equipo_report_totals_costs_and_average_consumption_for_date_range(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create();

        $this->createFuelLoad($equipo, $user, '2026-12-01 08:00:00', 100, 100, 100000);
        $this->createFuelLoad($equipo, $user, '2026-12-10 08:00:00', 200, 200, 240000);
        $this->createFuelLoad($equipo, $user, '2026-12-20 08:00:00', 250, 100, 120000);
        $this->createFuelLoad($equipo, $user, '2027-01-01 08:00:00', 300, 400, 480000);
        $equipo->mantenciones()->create([
            'tipo' => 'correctiva',
            'estado' => 'completada',
            'fecha_realizada' => '2026-12-15 10:00:00',
            'costo' => 50000,
        ]);
        $equipo->mantenciones()->create([
            'tipo' => 'correctiva',
            'estado' => 'completada',
            'fecha_realizada' => '2027-01-02 10:00:00',
            'costo' => 70000,
        ]);

        $this->withToken($token)->getJson(
            "/api/equipos/{$equipo->id}/reporte?desde=2026-12-10&hasta=2026-12-31",
        )->assertOk()
            ->assertJsonPath('data.periodo.desde', '2026-12-10')
            ->assertJsonPath('data.periodo.hasta', '2026-12-31')
            ->assertJsonPath('data.litros_totales', 300)
            ->assertJsonPath('data.gasto_combustible_clp', 360000)
            ->assertJsonPath('data.gasto_mantenciones_clp', 50000)
            ->assertJsonPath('data.rendimiento_promedio_l_h', 2);
    }

    public function test_report_requires_a_valid_date_range(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create();

        $this->withToken($token)->getJson("/api/equipos/{$equipo->id}/reporte?desde=2026-12-31&hasta=2026-12-01")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hasta');
    }

    public function test_report_and_preventive_maintenance_endpoints_require_a_token(): void
    {
        $equipo = Equipo::factory()->create();

        $this->getJson("/api/equipos/{$equipo->id}/reporte?desde=2026-12-01&hasta=2026-12-31")
            ->assertUnauthorized();
        $this->getJson('/api/equipos/mantencion-preventiva')->assertUnauthorized();
    }

    public function test_creating_maintenance_rejects_a_horometer_below_the_equipment_current_value(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create(['horometro_actual' => 100]);

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/mantenciones", [
            'tipo' => 'preventiva',
            'estado' => 'en_proceso',
            'horometro_programado' => 150,
            'fecha_programada' => '2026-12-28 09:00:00',
            'costo' => 20000,
            'detalle' => 'Revisión preventiva',
            'horometro_realizado' => 99,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('horometro_realizado');

        $this->assertDatabaseCount('mantenciones', 0);
        $this->assertDatabaseHas('equipos', ['id' => $equipo->id, 'horometro_actual' => 100]);
    }

    public function test_creating_maintenance_advances_equipment_horometer_when_the_reading_is_higher(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create(['horometro_actual' => 100]);

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/mantenciones", [
            'tipo' => 'preventiva',
            'estado' => 'en_proceso',
            'horometro_programado' => 150,
            'fecha_programada' => '2026-12-28 09:00:00',
            'costo' => 20000,
            'detalle' => 'Revisión preventiva',
            'horometro_realizado' => 125,
        ])->assertCreated()
            ->assertJsonPath('data.horometro_realizado', 125);

        $this->assertDatabaseHas('equipos', ['id' => $equipo->id, 'horometro_actual' => 125]);
        $this->assertDatabaseHas('mantenciones', [
            'equipo_id' => $equipo->id,
            'horometro_realizado' => 125,
        ]);
    }

    public function test_preventive_maintenance_endpoint_returns_only_equipment_over_250_hours(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $requiereDesdeCero = Equipo::factory()->create([
            'codigo' => 'PREV-251',
            'horometro_actual' => 251,
            'ultimo_horometro_mantencion' => 0,
        ]);
        $requiereDesdeUltima = Equipo::factory()->create([
            'codigo' => 'PREV-1251',
            'horometro_actual' => 1251,
            'ultimo_horometro_mantencion' => 1000,
        ]);
        Equipo::factory()->create([
            'codigo' => 'PREV-1250',
            'horometro_actual' => 1250,
            'ultimo_horometro_mantencion' => 1000,
        ]);

        $this->withToken($token)->getJson('/api/equipos/mantencion-preventiva')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['id' => $requiereDesdeCero->id])
            ->assertJsonFragment(['id' => $requiereDesdeUltima->id])
            ->assertJsonMissing(['codigo' => 'PREV-1250']);
    }

    public function test_fuel_and_manual_maintenance_require_their_clp_amounts(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create();

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/cargas-combustible", [
            'fecha_carga' => '2026-12-20 08:00:00',
            'litros' => 100,
            'horometro_registro' => 1000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('costo_total');

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/mantenciones", [
            'tipo' => 'correctiva',
            'horometro_programado' => 1000,
            'fecha_programada' => '2026-12-20 08:00:00',
            'detalle' => 'Cambio de filtro',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('costo');
    }

    private function createFuelLoad(
        Equipo $equipo,
        User $user,
        string $fechaCarga,
        float $horometro,
        float $litros,
        float $costo,
    ): CargaCombustible {
        return CargaCombustible::factory()->for($equipo)->create([
            'user_id' => $user->id,
            'fecha_carga' => $fechaCarga,
            'horometro_registro' => $horometro,
            'litros' => $litros,
            'costo_total' => $costo,
        ]);
    }
}

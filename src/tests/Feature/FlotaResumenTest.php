<?php

namespace Tests\Feature;

use App\Models\CargaCombustible;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FlotaResumenTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_fleet_summary_returns_status_fuel_and_maintenance_alert_totals(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $proximo = Equipo::factory()->create([
            'codigo' => 'EQ-PROXIMO',
            'estado' => 'operativo',
            'horometro_actual' => 235,
            'ultimo_horometro_mantencion' => 0,
            'intervalo_mantencion_horas' => 250,
        ]);
        $vencido = Equipo::factory()->create([
            'codigo' => 'EQ-VENCIDO',
            'estado' => 'en_mantencion',
            'horometro_actual' => 260,
            'ultimo_horometro_mantencion' => 0,
            'intervalo_mantencion_horas' => 250,
        ]);
        Equipo::factory()->create([
            'estado' => 'fuera_de_servicio',
            'horometro_actual' => 100,
            'ultimo_horometro_mantencion' => 0,
            'intervalo_mantencion_horas' => 250,
        ]);
        CargaCombustible::factory()->create([
            'equipo_id' => $proximo->id,
            'user_id' => $user->id,
            'litros' => 50.25,
            'costo_total' => 60000,
        ]);
        CargaCombustible::factory()->create([
            'equipo_id' => $vencido->id,
            'user_id' => $user->id,
            'litros' => 75.5,
            'costo_total' => 90000.50,
        ]);

        $this->withToken($token)->getJson('/api/flota/resumen')
            ->assertOk()
            ->assertJsonPath('data.total_equipos', 3)
            ->assertJsonPath('data.equipos_por_estado.operativo', 1)
            ->assertJsonPath('data.equipos_por_estado.en_mantencion', 1)
            ->assertJsonPath('data.equipos_por_estado.fuera_de_servicio', 1)
            ->assertJsonPath('data.combustible.total_cargas', 2)
            ->assertJsonPath('data.combustible.litros_acumulados', 125.75)
            ->assertJsonPath('data.combustible.costo_acumulado', 150000.5)
            ->assertJsonPath('data.alertas_mantencion.proxima.total', 1)
            ->assertJsonPath('data.alertas_mantencion.proxima.equipos.0.id', $proximo->id)
            ->assertJsonPath('data.alertas_mantencion.vencida.total', 1)
            ->assertJsonPath('data.alertas_mantencion.vencida.equipos.0.id', $vencido->id);
    }

    public function test_all_protected_api_routes_return_401_without_a_token(): void
    {
        $requests = [
            ['GET', '/api/auth/me'],
            ['POST', '/api/auth/logout'],
            ['GET', '/api/flota/resumen'],
            ['GET', '/api/equipos'],
            ['POST', '/api/equipos'],
            ['GET', '/api/equipos/999999'],
            ['PATCH', '/api/equipos/999999'],
            ['DELETE', '/api/equipos/999999'],
            ['POST', '/api/equipos/999999/cargas-combustible'],
            ['GET', '/api/equipos/999999/mantenciones'],
            ['POST', '/api/equipos/999999/mantenciones'],
            ['PATCH', '/api/mantenciones/999999'],
        ];

        foreach ($requests as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }

    public function test_invalid_equipo_payload_returns_a_structured_422_response(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;

        $this->withToken($token)->postJson('/api/equipos', [])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['codigo', 'nombre', 'tipo']]);

        $equipo = Equipo::factory()->create();

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/cargas-combustible", [])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['fecha_carga', 'litros', 'horometro_registro']]);

        $this->withToken($token)->postJson("/api/equipos/{$equipo->id}/mantenciones", ['tipo' => 'invalida'])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['tipo']]);
    }

    public function test_authenticated_requests_for_missing_resources_return_404(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/equipos/999999')->assertNotFound();
        $this->withToken($token)->postJson('/api/equipos/999999/cargas-combustible', [])->assertNotFound();
        $this->withToken($token)->getJson('/api/equipos/999999/mantenciones')->assertNotFound();
        $this->withToken($token)->postJson('/api/equipos/999999/mantenciones', [])->assertNotFound();
        $this->withToken($token)->patchJson('/api/mantenciones/999999', [])->assertNotFound();
    }
}

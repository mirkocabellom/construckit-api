<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class EquipoControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_equipo_routes_require_a_sanctum_token(): void
    {
        $this->getJson('/api/equipos')->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_read_update_and_soft_delete_an_equipo(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;

        $created = $this->withToken($token)->postJson('/api/equipos', [
            'codigo' => 'EQ-API-1',
            'patente' => 'AB-CD-12',
            'nombre' => 'Excavadora API',
            'tipo' => 'excavadora',
            'marca' => 'CAT',
            'horometro_actual' => 230,
            'intervalo_mantencion_horas' => 250,
            'ultimo_horometro_mantencion' => 0,
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.codigo', 'EQ-API-1')
            ->assertJsonPath('data.patente', 'AB-CD-12')
            ->assertJsonPath('data.horas_desde_ultima_mantencion', 230)
            ->assertJsonPath('data.horas_restantes_mantencion', 20)
            ->assertJsonPath('data.alerta_mantencion', 'proxima');
        $equipoId = $created->json('data.id');

        $this->withToken($token)->getJson("/api/equipos/{$equipoId}")
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Excavadora API');
        $this->withToken($token)->patchJson("/api/equipos/{$equipoId}", [
            'nombre' => 'Excavadora actualizada',
        ])->assertOk()
            ->assertJsonPath('data.nombre', 'Excavadora actualizada');
        $this->withToken($token)->deleteJson("/api/equipos/{$equipoId}")
            ->assertOk();

        $this->assertSoftDeleted('equipos', ['id' => $equipoId]);
        $this->withToken($token)->getJson("/api/equipos/{$equipoId}")->assertNotFound();
    }

    public function test_equipo_resource_marks_overdue_maintenance_as_vencida(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        $equipo = Equipo::factory()->create([
            'horometro_actual' => 251,
            'intervalo_mantencion_horas' => 250,
            'ultimo_horometro_mantencion' => 0,
        ]);

        $this->withToken($token)->getJson("/api/equipos/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.horas_restantes_mantencion', -1)
            ->assertJsonPath('data.alerta_mantencion', 'vencida');
    }

    public function test_index_filters_and_paginates_equipos(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;
        Equipo::factory()->create(['codigo' => 'CAT-EX-01', 'nombre' => 'Excavadora CAT', 'tipo' => 'excavadora']);
        Equipo::factory()->create(['codigo' => 'VOL-CAM-01', 'nombre' => 'Camión Volvo', 'tipo' => 'camion_tolva']);

        $this->withToken($token)->getJson('/api/equipos?tipo=excavadora&search=CAT&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.codigo', 'CAT-EX-01');
    }

    public function test_equipo_state_must_be_one_of_the_supported_values(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('feature-test')->plainTextToken;

        $this->withToken($token)->postJson('/api/equipos', [
            'codigo' => 'EQ-INVALID-STATE',
            'nombre' => 'Equipo con estado inválido',
            'tipo' => 'excavadora',
            'estado' => 'detenido',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('estado');

        $equipo = Equipo::factory()->create(['estado' => 'operativo']);
        $this->withToken($token)->patchJson("/api/equipos/{$equipo->id}", [
            'estado' => 'detenido',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('estado');

        $this->assertDatabaseHas('equipos', [
            'id' => $equipo->id,
            'estado' => 'operativo',
        ]);
    }
}

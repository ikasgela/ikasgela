<?php

namespace Tests\Feature\Recursos\Cuestionarios;

use App\Models\Actividad;
use App\Models\Cuestionario;
use App\Models\Curso;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class CuestionariosAsociarActividadTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_actividad()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $cuestionario1 = Cuestionario::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $cuestionario2 = Cuestionario::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $cuestionario3 = Cuestionario::factory()->create([
            'curso_id' => $curso->id,
        ]);

        $actividad->cuestionarios()->attach($cuestionario1);
        $actividad->cuestionarios()->attach($cuestionario3);

        // When
        $response = $this->get(route('cuestionarios.actividad', $actividad));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([
            __('Resources: Questionnaires'),
            __('Assigned resources'),
            $cuestionario1->repositorio,
            $cuestionario3->repositorio,
            __('Available resources'),
            $cuestionario2->repositorio,
        ]);
    }

    public function test_asociar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $cuestionario1 = Cuestionario::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $cuestionario2 = Cuestionario::factory()->create([
            'curso_id' => $curso->id,
        ]);

        // When
        $this->post(route('cuestionarios.asociar', $actividad), ['seleccionadas' => [$cuestionario1->id, $cuestionario2->id]]);

        // Then
        $this->assertCount(2, $actividad->cuestionarios()->get());
    }

    public function test_asociar_requires_seleccionadas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('cuestionarios.asociar', $actividad), ['seleccionadas' => null]);

        // Then
        $response->assertSessionHasErrors('seleccionadas');
    }

    public function test_desasociar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $cuestionario1 = Cuestionario::factory()->create();
        $cuestionario2 = Cuestionario::factory()->create();

        $actividad->cuestionarios()->attach($cuestionario1);
        $actividad->cuestionarios()->attach($cuestionario2);

        // When
        $this->delete(route('cuestionarios.desasociar', [$actividad, $cuestionario1]));

        // Then
        $this->assertCount(1, $actividad->cuestionarios()->get());
    }
}

<?php

namespace Tests\Feature\Recursos\Rubrics;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\Rubric;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class RubricsAsociarActividadTest extends TestCase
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
        $rubric1 = Rubric::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $rubric2 = Rubric::factory()->create([
            'curso_id' => $curso->id,
            'plantilla' => true,
        ]);
        $rubric3 = Rubric::factory()->create([
            'curso_id' => $curso->id,
        ]);

        $actividad->rubrics()->attach($rubric1);
        $actividad->rubrics()->attach($rubric3);

        // When
        $response = $this->get(route('rubrics.actividad', $actividad));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([
            __('Resources: Rubrics'),
            __('Assigned resources'),
            $rubric1->titulo,
            $rubric3->titulo,
            __('Available resources'),
            $rubric2->titulo,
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
        $rubric1 = Rubric::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $rubric2 = Rubric::factory()->create([
            'curso_id' => $curso->id,
        ]);

        // When
        $this->post(route('rubrics.asociar', $actividad), ['seleccionadas' => [$rubric1->id, $rubric2->id]]);

        // Then
        $this->assertCount(2, $actividad->rubrics()->get());
    }

    public function test_asociar_requires_seleccionadas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('rubrics.asociar', $actividad), ['seleccionadas' => null]);

        // Then
        $response->assertSessionHasErrors('seleccionadas');
    }

    public function test_desasociar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $rubric1 = Rubric::factory()->create();
        $rubric2 = Rubric::factory()->create();

        $actividad->rubrics()->attach($rubric1);
        $actividad->rubrics()->attach($rubric2);

        // When
        $this->delete(route('rubrics.desasociar', [$actividad, $rubric1]));

        // Then
        $this->assertCount(1, $actividad->rubrics()->get());
    }
}

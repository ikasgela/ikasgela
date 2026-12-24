<?php

namespace Tests\Feature\Profesor;

use App\Models\Curso;
use App\Models\Milestone;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class TutorControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_index()
    {
        // Auth
        $this->actingAs($this->tutor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);

        // When
        $response = $this->get(route('tutor.index'));

        // Then
        $response->assertSuccessful()->assertSee(__('Group report'));
    }

    public function test_index_con_milestone_ajuste_fijo()
    {
        // Auth
        $this->actingAs($this->tutor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $milestone = Milestone::factory()->create([
            'curso_id' => $curso->id,
            'ajuste_proporcional_nota' => 'fijo',
            'num_actividades_obligatorias' => 5,
        ]);
        session(['filtrar_milestone_actual' => $milestone->id]);

        // When
        $response = $this->get(route('tutor.index'));

        // Then
        $response->assertSuccessful()->assertSee(__('Fixed'));
    }

    public function test_not_profesor_tutor_not_index()
    {
        // Auth
        $this->actingAs($this->not_profesor_tutor);

        // When
        $response = $this->get(route('tutor.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // When
        $response = $this->get(route('tutor.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_tareas_enviadas()
    {
        // Auth
        $this->actingAs($this->tutor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);

        // When
        $response = $this->get(route('tutor.tareas_enviadas'));

        // Then
        $response->assertSuccessful()->assertSee(__('Activities per day'));
    }

    public function test_not_profesor_tutor_not_tareas_enviadas()
    {
        // Auth
        $this->actingAs($this->not_profesor_tutor);

        // When
        $response = $this->get(route('tutor.tareas_enviadas'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_tareas_enviadas()
    {
        // When
        $response = $this->get(route('tutor.tareas_enviadas'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_export()
    {
        // Auth
        $this->actingAs($this->tutor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);

        // When
        $response = $this->get(route('tutor.export'));

        // Then
        $response->assertSuccessful();
    }

    public function test_not_profesor_tutor_not_export()
    {
        // Auth
        $this->actingAs($this->not_profesor_tutor);

        // When
        $response = $this->get(route('tutor.export'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_export()
    {
        // When
        $response = $this->get(route('tutor.export'));

        // Then
        $response->assertRedirect(route('login'));
    }
}

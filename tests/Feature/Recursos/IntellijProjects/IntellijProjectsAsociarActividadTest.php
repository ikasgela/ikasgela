<?php

namespace Tests\Feature\Recursos\IntellijProjects;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\IntellijProject;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class IntellijProjectsAsociarActividadTest extends TestCase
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
        $intellij_project1 = IntellijProject::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $intellij_project2 = IntellijProject::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $intellij_project3 = IntellijProject::factory()->create([
            'curso_id' => $curso->id,
        ]);

        $actividad->intellij_projects()->attach($intellij_project1);
        $actividad->intellij_projects()->attach($intellij_project3);

        // When
        $response = $this->get(route('intellij_projects.actividad', $actividad));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([
            __('Resources: IntelliJ projects'),
            __('Assigned resources'),
            $intellij_project1->repositorio,
            $intellij_project3->repositorio,
            __('Available resources'),
            $intellij_project2->repositorio,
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
        $intellij_project1 = IntellijProject::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $intellij_project2 = IntellijProject::factory()->create([
            'curso_id' => $curso->id,
        ]);

        // When
        $this->post(route('intellij_projects.asociar', $actividad), ['seleccionadas' => [$intellij_project1->id, $intellij_project2->id]]);

        // Then
        $this->assertCount(2, $actividad->intellij_projects()->get());
    }

    public function test_asociar_requires_seleccionadas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('intellij_projects.asociar', $actividad), ['seleccionadas' => null]);

        // Then
        $response->assertSessionHasErrors('seleccionadas');
    }

    public function test_desasociar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $intellij_project1 = IntellijProject::factory()->create();
        $intellij_project2 = IntellijProject::factory()->create();

        $actividad->intellij_projects()->attach($intellij_project1);
        $actividad->intellij_projects()->attach($intellij_project2);

        // When
        $this->delete(route('intellij_projects.desasociar', [$actividad, $intellij_project1]));

        // Then
        $this->assertCount(1, $actividad->intellij_projects()->get());
    }
}

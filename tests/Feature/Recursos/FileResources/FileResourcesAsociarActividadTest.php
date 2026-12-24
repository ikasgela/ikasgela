<?php

namespace Tests\Feature\Recursos\FileResources;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\FileResource;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class FileResourcesAsociarActividadTest extends TestCase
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
        $file_resource1 = FileResource::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $file_resource2 = FileResource::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $file_resource3 = FileResource::factory()->create([
            'curso_id' => $curso->id,
        ]);

        $actividad->file_resources()->attach($file_resource1);
        $actividad->file_resources()->attach($file_resource3);

        // When
        $response = $this->get(route('file_resources.actividad', $actividad));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([
            __('Resources: Files'),
            __('Assigned resources'),
            $file_resource1->repositorio,
            $file_resource3->repositorio,
            __('Available resources'),
            $file_resource2->repositorio,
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
        $file_resource1 = FileResource::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $file_resource2 = FileResource::factory()->create([
            'curso_id' => $curso->id,
        ]);

        // When
        $this->post(route('file_resources.asociar', $actividad), ['seleccionadas' => [$file_resource1->id, $file_resource2->id]]);

        // Then
        $this->assertCount(2, $actividad->file_resources()->get());
    }

    public function test_asociar_requires_seleccionadas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('file_resources.asociar', $actividad), ['seleccionadas' => null]);

        // Then
        $response->assertSessionHasErrors('seleccionadas');
    }

    public function test_desasociar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $file_resource1 = FileResource::factory()->create();
        $file_resource2 = FileResource::factory()->create();

        $actividad->file_resources()->attach($file_resource1);
        $actividad->file_resources()->attach($file_resource2);

        // When
        $this->delete(route('file_resources.desasociar', [$actividad, $file_resource1]));

        // Then
        $this->assertCount(1, $actividad->file_resources()->get());
    }
}

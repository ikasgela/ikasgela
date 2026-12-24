<?php

namespace Tests\Feature\Recursos\MarkdownTexts;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\MarkdownText;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class MarkdownTextsAsociarActividadTest extends TestCase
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
        $markdown_text1 = MarkdownText::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $markdown_text2 = MarkdownText::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $markdown_text3 = MarkdownText::factory()->create([
            'curso_id' => $curso->id,
        ]);

        $actividad->markdown_texts()->attach($markdown_text1);
        $actividad->markdown_texts()->attach($markdown_text3);

        // When
        $response = $this->get(route('markdown_texts.actividad', $actividad));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([
            __('Resources: Markdown texts'),
            __('Assigned resources'),
            $markdown_text1->repositorio,
            $markdown_text3->repositorio,
            __('Available resources'),
            $markdown_text2->repositorio,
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
        $markdown_text1 = MarkdownText::factory()->create([
            'curso_id' => $curso->id,
        ]);
        $markdown_text2 = MarkdownText::factory()->create([
            'curso_id' => $curso->id,
        ]);

        // When
        $this->post(route('markdown_texts.asociar', $actividad), ['seleccionadas' => [$markdown_text1->id, $markdown_text2->id]]);

        // Then
        $this->assertCount(2, $actividad->markdown_texts()->get());
    }

    public function test_asociar_requires_seleccionadas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('markdown_texts.asociar', $actividad), ['seleccionadas' => null]);

        // Then
        $response->assertSessionHasErrors('seleccionadas');
    }

    public function test_desasociar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $markdown_text1 = MarkdownText::factory()->create();
        $markdown_text2 = MarkdownText::factory()->create();

        $actividad->markdown_texts()->attach($markdown_text1);
        $actividad->markdown_texts()->attach($markdown_text2);

        // When
        $this->delete(route('markdown_texts.desasociar', [$actividad, $markdown_text1]));

        // Then
        $this->assertCount(1, $actividad->markdown_texts()->get());
    }

    public function test_desasociar_desde_preview_vuelve_a_preview()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $markdown_text = MarkdownText::factory()->create();
        $actividad->markdown_texts()->attach($markdown_text);

        // When
        $response = $this->delete(route('markdown_texts.desasociar', [$actividad, $markdown_text]), ['volver_preview' => '1']);

        // Then
        $this->assertCount(0, $actividad->markdown_texts()->get());
        $response->assertRedirect(route('actividades.preview', $actividad));
    }

    public function test_desasociar_desde_gestion_vuelve_a_gestion()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $markdown_text = MarkdownText::factory()->create();
        $actividad->markdown_texts()->attach($markdown_text);

        // When
        $response = $this->delete(route('markdown_texts.desasociar', [$actividad, $markdown_text]));

        // Then
        $this->assertCount(0, $actividad->markdown_texts()->get());
        $response->assertRedirect(route('markdown_texts.actividad', $actividad));
    }

    public function test_preview_muestra_boton_desasociar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $markdown_text = MarkdownText::factory()->create();
        $actividad->markdown_texts()->attach($markdown_text);

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then
        $response->assertSuccessful();
        $response->assertSee(route('markdown_texts.desasociar', [
            'actividad' => $actividad->id,
            'markdown_text' => $markdown_text->id,
        ]), escape: false);
    }

    public function test_preview_boton_desasociar_no_visible_para_alumno()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $markdown_text = MarkdownText::factory()->create();
        $actividad->markdown_texts()->attach($markdown_text);

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then
        $response->assertSuccessful();
        $response->assertDontSee(route('markdown_texts.desasociar', [
            'actividad' => $actividad->id,
            'markdown_text' => $markdown_text->id,
        ]), escape: false);
    }
}

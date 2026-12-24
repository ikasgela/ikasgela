<?php

namespace Tests\Feature\SafeExam;

use App\Models\Actividad;
use App\Models\SafeExam;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class SafeExamActividadTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_preview_muestra_boton_safe_exam_para_plantilla()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then
        $response->assertSuccessful();
        $this->assertDatabaseHas('safe_exams', ['actividad_id' => $actividad->id, 'curso_id' => null]);
        $response->assertSee(route('safe_exam.allowed', [$actividad->safe_exam->id]));
    }

    public function test_preview_no_muestra_boton_safe_exam_para_no_plantilla()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => false]);

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then
        $response->assertSuccessful();
        $response->assertDontSee('bi-shield-check');
        $this->assertDatabaseMissing('safe_exams', ['actividad_id' => $actividad->id]);
    }

    public function test_preview_no_muestra_boton_safe_exam_para_alumno()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then — la gestión de SEB es exclusiva de admin/profesor
        $response->assertSuccessful();
        $response->assertDontSee('bi-shield-check');
        $this->assertDatabaseMissing('safe_exams', ['actividad_id' => $actividad->id]);
    }

    public function test_allowed_actividad()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $safe_exam = SafeExam::create(['actividad_id' => $actividad->id]);

        // When
        $response = $this->get(route('safe_exam.allowed', $safe_exam));

        // Then
        $response->assertSuccessful();
        $response->assertSee(__('Allowed apps and URLs'));
        $response->assertSee($actividad->pretty_name);
        $response->assertSee(route('actividades.preview', [$actividad->id]), escape: false);
    }

    public function test_allowed_actividad_profesor()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $safe_exam = SafeExam::create(['actividad_id' => $actividad->id]);

        // When
        $response = $this->get(route('safe_exam.allowed', $safe_exam));

        // Then
        $response->assertSuccessful();
        $response->assertSee($actividad->pretty_name);
    }

    public function test_allowed_actividad_back_a_preview()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $safe_exam = SafeExam::create(['actividad_id' => $actividad->id]);

        // When
        $response = $this->get(route('safe_exam.allowed', $safe_exam));

        // Then — el botón «Volver» apunta a la vista previa de la actividad, no al índice
        $response->assertSee('href="' . route('actividades.preview', [$actividad->id]) . '"', escape: false);
    }
}

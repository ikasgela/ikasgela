<?php

namespace Tests\Feature\Recursos\TestResults;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\TestResult;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class TestResultsExtraTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_toggle_titulo_visible()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $curso = Curso::factory()->create();
        $test_result = TestResult::factory()->create(['curso_id' => $curso->id]);
        $actividad->test_results()->attach($test_result);

        $this->assertDatabaseHas('actividad_test_result', [
            'test_result_id' => $test_result->id,
            'titulo_visible' => true,
        ]);

        // When
        $response = $this->post(route('test_results.toggle.titulo_visible', [$actividad, $test_result]));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividad_test_result', [
            'test_result_id' => $test_result->id,
            'titulo_visible' => false,
        ]);
    }

    public function test_toggle_descripcion_visible()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $curso = Curso::factory()->create();
        $test_result = TestResult::factory()->create(['curso_id' => $curso->id]);
        $actividad->test_results()->attach($test_result);

        $this->assertDatabaseHas('actividad_test_result', [
            'test_result_id' => $test_result->id,
            'descripcion_visible' => true,
        ]);

        // When
        $response = $this->post(route('test_results.toggle.descripcion_visible', [$actividad, $test_result]));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividad_test_result', [
            'test_result_id' => $test_result->id,
            'descripcion_visible' => false,
        ]);
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->create();
        $count = TestResult::count();

        // When
        $response = $this->post(route('test_results.duplicar', $test_result));

        // Then
        $response->assertRedirect(route('test_results.index'));
        $this->assertSame($count + 1, TestResult::count());
    }

    public function test_rellenar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->create(['completado' => false]);

        // When
        $response = $this->put(route('test_results.rellenar', $test_result), [
            'num_correctas' => 8,
            'num_incorrectas' => 2,
        ]);

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('test_results', [
            'id' => $test_result->id,
            'completado' => true,
            'num_correctas' => 8,
            'num_incorrectas' => 2,
        ]);
    }

    public function test_not_auth_not_toggle()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->post(route('test_results.toggle.titulo_visible', [$actividad, $test_result]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->post(route('test_results.duplicar', $test_result));

        // Then
        $response->assertForbidden();
    }

    public function test_resultado_cuando_sin_preguntas()
    {
        $test_result = TestResult::factory()->create(['num_preguntas' => 0]);

        $this->assertEquals('?', $test_result->resultado());
    }

    public function test_duplicar_con_curso_destino()
    {
        $curso_destino = Curso::factory()->create();
        $test_result = TestResult::factory()->create();

        $clon = $test_result->duplicar($curso_destino);

        $this->assertEquals($curso_destino->id, $clon->curso_id);
    }
}

<?php

namespace Tests\Feature\Recursos\Cuestionarios;

use App\Http\Middleware\UserLocale;
use App\Models\Cuestionario;
use App\Models\Curso;
use App\Models\Pregunta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Once;
use Override;
use Tests\TestCase;

class PreguntasCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'titulo', 'texto', 'cuestionario_id',
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_index()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->get(route('preguntas.index'));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_profesor_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('preguntas.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('preguntas.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        // When
        $response = $this->get(route('preguntas.create'));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('preguntas.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('preguntas.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $pregunta = Pregunta::factory()->make();
        $total = Pregunta::all()->count();

        // When
        $this->post(route('preguntas.store'), $pregunta->toArray());

        // Then
        $this->assertCount($total + 1, Pregunta::all());
    }

    public function test_store_then_edit()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $pregunta = Pregunta::factory()->make();

        // When
        $response = $this->post(route('preguntas.store'), $pregunta->toArray());

        // Then
        $guardado = Pregunta::orderBy('id', 'desc')->first();
        $response->assertLocation(route('preguntas.edit', $guardado));
    }

    public function test_not_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $pregunta = Pregunta::factory()->make();

        // When
        $response = $this->post(route('preguntas.store'), $pregunta->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $pregunta = Pregunta::factory()->make();

        // When
        $response = $this->post(route('preguntas.store'), $pregunta->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $total = Pregunta::all()->count();

        $empty = new Pregunta;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('preguntas.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $pregunta = Pregunta::factory()->make([$field => null]);

        // When
        $response = $this->post(route('preguntas.store'), $pregunta->toArray());

        // Then
        $response->assertSessionHasErrors($field);
    }

    public function test_store_testing_not_required_fields()
    {
        foreach ($this->required as $field) {
            $this->storeRequires($field);
        }
    }

    public function test_show()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->get(route('preguntas.show', $pregunta));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_profesor_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->get(route('preguntas.show', $pregunta));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->get(route('preguntas.show', $pregunta));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $pregunta = $this->createPreguntaInCurso();

        // When
        $response = $this->get(route('preguntas.edit', $pregunta), $pregunta->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$pregunta->texto, __('Save')]);
    }

    public function test_not_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->get(route('preguntas.edit', $pregunta), $pregunta->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->get(route('preguntas.edit', $pregunta), $pregunta->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $pregunta = $this->createPreguntaInCurso();
        $pregunta->texto = 'Updated';

        // When
        $this->put(route('preguntas.update', $pregunta), $pregunta->toArray());

        // Then
        $this->assertDatabaseHas('preguntas', ['id' => $pregunta->id, 'texto' => $pregunta->texto]);
    }

    public function test_not_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $pregunta = Pregunta::factory()->create();
        $pregunta->texto = 'Updated';

        // When
        $response = $this->put(route('preguntas.update', $pregunta), $pregunta->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $pregunta = Pregunta::factory()->create();
        $pregunta->texto = 'Updated';

        // When
        $response = $this->put(route('preguntas.update', $pregunta), $pregunta->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $pregunta = $this->createPreguntaInCurso();
        $empty = new Pregunta;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('preguntas.update', $pregunta), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);
        Once::flush();

        // Given
        $pregunta = $this->createPreguntaInCurso();
        $pregunta->$field = null;

        // When
        $response = $this->put(route('preguntas.update', $pregunta), $pregunta->toArray());

        // Then
        $response->assertSessionHasErrors($field);
    }

    public function test_update_testing_not_required_fields()
    {
        foreach ($this->required as $field) {
            $this->updateRequires($field);
        }
    }

    public function test_delete()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $pregunta = $this->createPreguntaInCurso();

        // When
        $this->delete(route('preguntas.destroy', $pregunta));

        // Then
        $this->assertDatabaseMissing('preguntas', $pregunta->toArray());
    }

    public function test_not_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->delete(route('preguntas.destroy', $pregunta));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->delete(route('preguntas.destroy', $pregunta));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $pregunta = Pregunta::factory()->create();
        $count = Pregunta::count();

        // When
        $this->post(route('preguntas.duplicar', $pregunta));

        // Then
        $this->assertSame($count + 1, Pregunta::count());
    }

    public function test_not_profesor_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->post(route('preguntas.duplicar', $pregunta));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->post(route('preguntas.duplicar', $pregunta));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_reordenar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $a1 = Pregunta::factory()->create();
        $a2 = Pregunta::factory()->create();
        $orden1 = $a1->orden;
        $orden2 = $a2->orden;

        // When
        $this->post(route('preguntas.reordenar', [$a1, $a2]));

        // Then
        $this->assertDatabaseHas('preguntas', ['id' => $a1->id, 'orden' => $orden2]);
        $this->assertDatabaseHas('preguntas', ['id' => $a2->id, 'orden' => $orden1]);
    }

    public function test_not_profesor_not_reordenar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $a1 = Pregunta::factory()->create();
        $a2 = Pregunta::factory()->create();

        // When
        $response = $this->post(route('preguntas.reordenar', [$a1, $a2]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_reordenar()
    {
        // Auth
        // Given
        $a1 = Pregunta::factory()->create();
        $a2 = Pregunta::factory()->create();

        // When
        $response = $this->post(route('preguntas.reordenar', [$a1, $a2]));

        // Then
        $response->assertRedirect(route('login'));
    }

    private function createPreguntaInCurso(): Pregunta
    {
        $curso = Curso::factory()->create();
        Cache::tags('user_' . $this->profesor->id)->put('curso_actual', $curso->id, config('ikasgela.eloquent_cache_time'));
        $cuestionario = Cuestionario::factory()->create(['curso_id' => $curso->id]);

        return Pregunta::factory()->create(['cuestionario_id' => $cuestionario->id]);
    }
}

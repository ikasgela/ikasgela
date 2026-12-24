<?php

namespace Tests\Feature\Estructura;

use App\Models\Curso;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class CursosCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'nombre', 'category_id', 'plazo_actividad',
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
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->get(route('cursos.index'));

        // Then
        $response->assertSuccessful()->assertSee($curso->nombre);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('cursos.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('cursos.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('cursos.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New course'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('cursos.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('cursos.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->make();
        $total = Curso::all()->count();

        // When
        $this->post(route('cursos.store'), $curso->toArray());

        // Then
        $this->assertEquals($total + 1, Curso::all()->count());
    }

    public function test_store_ocultar_resultados_globales()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->make();

        // When
        $this->post(route('cursos.store'), array_merge($curso->toArray(), [
            'ocultar_resultados_globales' => 1,
        ]));

        // Then
        $this->assertTrue(Curso::where('ocultar_resultados_globales', 1)->exists());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->make();

        // When
        $response = $this->post(route('cursos.store'), $curso->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $curso = Curso::factory()->make();

        // When
        $response = $this->post(route('cursos.store'), $curso->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Curso::all()->count();

        $empty = new Curso;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('cursos.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->make([$field => null]);

        // When
        $response = $this->post(route('cursos.store'), $curso->toArray());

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
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->get(route('cursos.show', $curso));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->get(route('cursos.show', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->get(route('cursos.show', $curso));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->get(route('cursos.edit', $curso), $curso->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$curso->nombre, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->get(route('cursos.edit', $curso), $curso->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->get(route('cursos.edit', $curso), $curso->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();
        $curso->nombre = 'Updated';

        // When
        $this->put(route('cursos.update', $curso), $curso->toArray());

        // Then
        $this->assertDatabaseHas('cursos', ['id' => $curso->id, 'nombre' => $curso->nombre]);
    }

    public function test_update_ocultar_resultados_globales()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $this->put(route('cursos.update', $curso), array_merge($curso->toArray(), [
            'ocultar_resultados_globales' => 1,
        ]));

        // Then
        $this->assertDatabaseHas('cursos', ['id' => $curso->id, 'ocultar_resultados_globales' => 1]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();
        $curso->nombre = 'Updated';

        // When
        $response = $this->put(route('cursos.update', $curso), $curso->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $curso = Curso::factory()->create();
        $curso->nombre = 'Updated';

        // When
        $response = $this->put(route('cursos.update', $curso), $curso->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();
        $empty = new Curso;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('cursos.update', $curso), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();
        $curso->$field = null;

        // When
        $response = $this->put(route('cursos.update', $curso), $curso->toArray());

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
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $this->delete(route('cursos.destroy', $curso));

        // Then
        $this->assertDatabaseMissing('cursos', $curso->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->delete(route('cursos.destroy', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->delete(route('cursos.destroy', $curso));

        // Then
        $response->assertRedirect(route('login'));
    }
}

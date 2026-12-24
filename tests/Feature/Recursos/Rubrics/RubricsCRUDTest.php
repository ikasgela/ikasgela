<?php

namespace Tests\Feature\Recursos\Rubrics;

use App\Models\Rubric;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class RubricsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'titulo',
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
        $rubric = Rubric::factory()->create([
            'plantilla' => true,
        ]);
        session(['filtrar_curso_actual' => $rubric->curso_id]);

        // When
        $response = $this->get(route('rubrics.index'));

        // Then
        $response->assertSuccessful()->assertSee($rubric->titulo);
    }

    public function test_not_plantilla_not_index()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->get(route('rubrics.index'));

        // Then
        $response->assertDontSee($rubric->titulo);
    }

    public function test_index_admin_filtro()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $rubric = Rubric::factory()->create([
            'plantilla' => true,
        ]);

        // When
        $response = $this->post(route('rubrics.index.filtro', ['curso_id' => $rubric->curso_id]));

        // Then
        $response->assertSuccessful()->assertSee($rubric->titulo);
    }

    public function test_not_admin_profesor_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('rubrics.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('rubrics.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        // When
        $response = $this->get(route('rubrics.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New rubric'), __('Save')]);
    }

    public function test_not_admin_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('rubrics.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('rubrics.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rubric = Rubric::factory()->make();
        $total = Rubric::all()->count();

        // When
        $this->post(route('rubrics.store'), $rubric->toArray());

        // Then
        $this->assertEquals($total + 1, Rubric::all()->count());
    }

    public function test_not_admin_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rubric = Rubric::factory()->make();

        // When
        $response = $this->post(route('rubrics.store'), $rubric->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $rubric = Rubric::factory()->make();

        // When
        $response = $this->post(route('rubrics.store'), $rubric->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $total = Rubric::all()->count();

        $empty = new Rubric;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $this->post(route('rubrics.store'), $empty->toArray());

        // Then
        $this->assertCount($total + 1, Rubric::all());
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rubric = Rubric::factory()->make([$field => null]);

        // When
        $response = $this->post(route('rubrics.store'), $rubric->toArray());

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
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->get(route('rubrics.show', $rubric));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Rubric'), $rubric->titulo]);
    }

    public function test_not_admin_profesor_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->get(route('rubrics.show', $rubric));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->get(route('rubrics.show', $rubric));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->get(route('rubrics.edit', $rubric), $rubric->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$rubric->titulo, __('Save')]);
    }

    public function test_not_admin_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->get(route('rubrics.edit', $rubric), $rubric->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->get(route('rubrics.edit', $rubric), $rubric->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rubric = Rubric::factory()->create();
        $rubric->titulo = 'Updated';

        // When
        $this->put(route('rubrics.update', $rubric), $rubric->toArray());

        // Then
        $this->assertDatabaseHas('rubrics', ['id' => $rubric->id, 'titulo' => $rubric->titulo]);
    }

    public function test_not_admin_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rubric = Rubric::factory()->create();
        $rubric->titulo = 'Updated';

        // When
        $response = $this->put(route('rubrics.update', $rubric), $rubric->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $rubric = Rubric::factory()->create();
        $rubric->titulo = 'Updated';

        // When
        $response = $this->put(route('rubrics.update', $rubric), $rubric->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rubric = Rubric::factory()->create();
        $empty = new Rubric;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('rubrics.update', $rubric), $empty->toArray());

        // Then
        $response->assertSessionDoesntHaveErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rubric = Rubric::factory()->create();
        $rubric->$field = null;

        // When
        $response = $this->put(route('rubrics.update', $rubric), $rubric->toArray());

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

        // Given
        $rubric = Rubric::factory()->create();

        // When
        $this->delete(route('rubrics.destroy', $rubric));

        // Then
        $this->assertDatabaseMissing('rubrics', $rubric->toArray());
    }

    public function test_not_admin_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->delete(route('rubrics.destroy', $rubric));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->delete(route('rubrics.destroy', $rubric));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rubric = Rubric::factory()->create();
        $count = Rubric::count();

        // When
        $response = $this->post(route('rubrics.duplicar', $rubric));

        // Then
        $response->assertRedirect(route('rubrics.index'));
        $this->assertSame($count + 1, Rubric::count());
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rubric = Rubric::factory()->create();

        // When
        $response = $this->post(route('rubrics.duplicar', $rubric));

        // Then
        $response->assertForbidden();
    }
}

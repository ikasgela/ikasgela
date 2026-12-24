<?php

namespace Tests\Feature\Estructura;

use App\Models\Actividad;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class ActividadesCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'nombre', 'unidad_id',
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
        $actividad = Actividad::factory()->create();
        session(['filtrar_curso_actual' => $actividad->unidad->curso_id]);

        // When
        $response = $this->get(route('actividades.index'));

        // Then
        $response->assertSuccessful()->assertSee($actividad->nombre);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('actividades.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('actividades.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('actividades.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New activity'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('actividades.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('actividades.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->make();
        $total = Actividad::all()->count();

        // When
        $this->post(route('actividades.store'), $actividad->toArray());

        // Then
        $this->assertEquals($total + 1, Actividad::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->make();

        // When
        $response = $this->post(route('actividades.store'), $actividad->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $actividad = Actividad::factory()->make();

        // When
        $response = $this->post(route('actividades.store'), $actividad->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Actividad::all()->count();

        $empty = new Actividad;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('actividades.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->make([$field => null]);

        // When
        $response = $this->post(route('actividades.store'), $actividad->toArray());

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
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('actividades.show', $actividad));

        // Then
        $response->assertSuccessful()->assertSee($actividad->nombre);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('actividades.show', $actividad));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('actividades.show', $actividad));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('actividades.edit', $actividad), $actividad->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$actividad->nombre, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('actividades.edit', $actividad), $actividad->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('actividades.edit', $actividad), $actividad->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create();
        $actividad->nombre = 'Updated';

        // When
        $this->put(route('actividades.update', $actividad), $actividad->toArray());

        // Then
        $this->assertDatabaseHas('actividades', ['id' => $actividad->id, 'nombre' => $actividad->nombre]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();
        $actividad->nombre = 'Updated';

        // When
        $response = $this->put(route('actividades.update', $actividad), $actividad->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $actividad = Actividad::factory()->create();
        $actividad->nombre = 'Updated';

        // When
        $response = $this->put(route('actividades.update', $actividad), $actividad->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create();
        $empty = new Actividad;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('actividades.update', $actividad), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create();
        $actividad->$field = null;

        // When
        $response = $this->put(route('actividades.update', $actividad), $actividad->toArray());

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
        $actividad = Actividad::factory()->create();

        // When
        $this->delete(route('actividades.destroy', $actividad));

        // Then
        $this->assertDatabaseMissing('actividades', $actividad->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->delete(route('actividades.destroy', $actividad));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->delete(route('actividades.destroy', $actividad));

        // Then
        $response->assertRedirect(route('login'));
    }
}

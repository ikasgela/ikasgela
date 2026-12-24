<?php

namespace Tests\Feature\Estructura;

use App\Models\Unidad;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class UnidadesCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'nombre', 'curso_id',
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
        $unidad = Unidad::factory()->create();
        session(['filtrar_curso_actual' => $unidad->curso_id]);

        // When
        $response = $this->get(route('unidades.index'));

        // Then
        $response->assertSuccessful()->assertSee($unidad->nombre);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('unidades.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('unidades.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('unidades.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New unit'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('unidades.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('unidades.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $unidad = Unidad::factory()->make();
        $total = Unidad::all()->count();

        // When
        $this->post(route('unidades.store'), $unidad->toArray());

        // Then
        $this->assertEquals($total + 1, Unidad::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $unidad = Unidad::factory()->make();

        // When
        $response = $this->post(route('unidades.store'), $unidad->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $unidad = Unidad::factory()->make();

        // When
        $response = $this->post(route('unidades.store'), $unidad->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Unidad::all()->count();

        $empty = new Unidad;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('unidades.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $unidad = Unidad::factory()->make([$field => null]);

        // When
        $response = $this->post(route('unidades.store'), $unidad->toArray());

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
        $unidad = Unidad::factory()->create();

        // When
        $response = $this->get(route('unidades.show', $unidad));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $unidad = Unidad::factory()->create();

        // When
        $response = $this->get(route('unidades.show', $unidad));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $unidad = Unidad::factory()->create();

        // When
        $response = $this->get(route('unidades.show', $unidad));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $unidad = Unidad::factory()->create();

        // When
        $response = $this->get(route('unidades.edit', $unidad), $unidad->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$unidad->nombre, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $unidad = Unidad::factory()->create();

        // When
        $response = $this->get(route('unidades.edit', $unidad), $unidad->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $unidad = Unidad::factory()->create();

        // When
        $response = $this->get(route('unidades.edit', $unidad), $unidad->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $unidad = Unidad::factory()->create();
        $unidad->nombre = 'Updated';

        // When
        $this->put(route('unidades.update', $unidad), $unidad->toArray());

        // Then
        $this->assertDatabaseHas('unidades', ['id' => $unidad->id, 'nombre' => $unidad->nombre]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $unidad = Unidad::factory()->create();
        $unidad->nombre = 'Updated';

        // When
        $response = $this->put(route('unidades.update', $unidad), $unidad->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $unidad = Unidad::factory()->create();
        $unidad->nombre = 'Updated';

        // When
        $response = $this->put(route('unidades.update', $unidad), $unidad->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $unidad = Unidad::factory()->create();
        $empty = new Unidad;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('unidades.update', $unidad), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $unidad = Unidad::factory()->create();
        $unidad->$field = null;

        // When
        $response = $this->put(route('unidades.update', $unidad), $unidad->toArray());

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
        $unidad = Unidad::factory()->create();

        // When
        $this->delete(route('unidades.destroy', $unidad));

        // Then
        unset($unidad->curso);
        $this->assertDatabaseMissing('unidades', $unidad->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $unidad = Unidad::factory()->create();

        // When
        $response = $this->delete(route('unidades.destroy', $unidad));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $unidad = Unidad::factory()->create();

        // When
        $response = $this->delete(route('unidades.destroy', $unidad));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_reordenar()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $a1 = Unidad::factory()->create();
        $a2 = Unidad::factory()->create();
        $orden1 = $a1->orden;
        $orden2 = $a2->orden;

        // When
        $this->post(route('unidades.reordenar', [$a1, $a2]));

        // Then
        $this->assertDatabaseHas('unidades', ['id' => $a1->id, 'orden' => $orden2]);
        $this->assertDatabaseHas('unidades', ['id' => $a2->id, 'orden' => $orden1]);
    }

    public function test_not_admin_profesor_not_reordenar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $a1 = Unidad::factory()->create(['orden' => 1]);
        $a2 = Unidad::factory()->create(['orden' => 2]);

        // When
        $response = $this->post(route('unidades.reordenar', [$a1, $a2]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_reordenar()
    {
        // Auth
        // Given
        $a1 = Unidad::factory()->create(['orden' => 1]);
        $a2 = Unidad::factory()->create(['orden' => 2]);

        // When
        $response = $this->post(route('unidades.reordenar', [$a1, $a2]));

        // Then
        $response->assertRedirect(route('login'));
    }
}

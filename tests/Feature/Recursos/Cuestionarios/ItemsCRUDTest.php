<?php

namespace Tests\Feature\Recursos\Cuestionarios;

use App\Http\Middleware\UserLocale;
use App\Models\Cuestionario;
use App\Models\Curso;
use App\Models\Item;
use App\Models\Pregunta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Once;
use Override;
use Tests\TestCase;

class ItemsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'texto', 'pregunta_id',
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
        $item = Item::factory()->create();

        // When
        $response = $this->get(route('items.index'));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_profesor_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('items.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('items.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        // When
        $response = $this->get(route('items.create'));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('items.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('items.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $item = Item::factory()->make();
        $total = Item::all()->count();

        // When
        $this->post(route('items.store'), $item->toArray());

        // Then
        $this->assertEquals($total + 1, Item::all()->count());
    }

    public function test_not_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $item = Item::factory()->make();

        // When
        $response = $this->post(route('items.store'), $item->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $item = Item::factory()->make();

        // When
        $response = $this->post(route('items.store'), $item->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $total = Item::all()->count();

        $empty = new Item;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('items.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $item = Item::factory()->make([$field => null]);

        // When
        $response = $this->post(route('items.store'), $item->toArray());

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
        $item = Item::factory()->create();

        // When
        $response = $this->get(route('items.show', $item));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_profesor_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $item = Item::factory()->create();

        // When
        $response = $this->get(route('items.show', $item));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $item = Item::factory()->create();

        // When
        $response = $this->get(route('items.show', $item));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $item = $this->createItemInCurso();

        // When
        $response = $this->get(route('items.edit', $item), $item->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$item->texto, __('Save')]);
    }

    public function test_not_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $item = Item::factory()->create();

        // When
        $response = $this->get(route('items.edit', $item), $item->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $item = Item::factory()->create();

        // When
        $response = $this->get(route('items.edit', $item), $item->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $item = $this->createItemInCurso();
        $item->texto = 'Updated';

        // When
        $this->put(route('items.update', $item), $item->toArray());

        // Then
        $this->assertDatabaseHas('items', ['id' => $item->id, 'texto' => $item->texto]);
    }

    public function test_not_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $item = Item::factory()->create();
        $item->texto = 'Updated';

        // When
        $response = $this->put(route('items.update', $item), $item->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $item = Item::factory()->create();
        $item->texto = 'Updated';

        // When
        $response = $this->put(route('items.update', $item), $item->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $item = $this->createItemInCurso();
        $empty = new Item;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('items.update', $item), $empty->toArray());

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
        $item = $this->createItemInCurso();
        $item->$field = null;

        // When
        $response = $this->put(route('items.update', $item), $item->toArray());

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
        $item = $this->createItemInCurso();

        // When
        $this->delete(route('items.destroy', $item));

        // Then
        $this->assertDatabaseMissing('items', $item->toArray());
    }

    public function test_not_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $item = Item::factory()->create();

        // When
        $response = $this->delete(route('items.destroy', $item));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $item = Item::factory()->create();

        // When
        $response = $this->delete(route('items.destroy', $item));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $item = Item::factory()->create();
        $count = Item::count();

        // When
        $this->post(route('items.duplicar', $item));

        // Then
        $this->assertSame($count + 1, Item::count());
    }

    public function test_not_profesor_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $item = Item::factory()->create();

        // When
        $response = $this->post(route('items.duplicar', $item));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        // Given
        $item = Item::factory()->create();

        // When
        $response = $this->post(route('items.duplicar', $item));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_reordenar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $a1 = Item::factory()->create();
        $a2 = Item::factory()->create();
        $orden1 = $a1->orden;
        $orden2 = $a2->orden;

        // When
        $this->post(route('items.reordenar', [$a1, $a2]));

        // Then
        $this->assertDatabaseHas('items', ['id' => $a1->id, 'orden' => $orden2]);
        $this->assertDatabaseHas('items', ['id' => $a2->id, 'orden' => $orden1]);
    }

    public function test_not_profesor_not_reordenar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $a1 = Item::factory()->create();
        $a2 = Item::factory()->create();

        // When
        $response = $this->post(route('items.reordenar', [$a1, $a2]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_reordenar()
    {
        // Auth
        // Given
        $a1 = Item::factory()->create();
        $a2 = Item::factory()->create();

        // When
        $response = $this->post(route('items.reordenar', [$a1, $a2]));

        // Then
        $response->assertRedirect(route('login'));
    }

    private function createItemInCurso(): Item
    {
        $curso = Curso::factory()->create();
        Cache::tags('user_' . $this->profesor->id)->put('curso_actual', $curso->id, config('ikasgela.eloquent_cache_time'));
        $cuestionario = Cuestionario::factory()->create(['curso_id' => $curso->id]);
        $pregunta = Pregunta::factory()->create(['cuestionario_id' => $cuestionario->id]);

        return Item::factory()->create(['pregunta_id' => $pregunta->id]);
    }
}

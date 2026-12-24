<?php

namespace Tests\Feature\Estructura;

use App\Models\Category;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class CategoriesCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'name', 'period_id',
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
        $category = Category::factory()->create();

        // When
        $response = $this->get(route('categories.index'));

        // Then
        $response->assertSuccessful()->assertSee($category->name);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('categories.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('categories.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('categories.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New category'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('categories.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('categories.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $category = Category::factory()->make();
        $total = Category::all()->count();

        // When
        $this->post(route('categories.store'), $category->toArray());

        // Then
        $this->assertEquals($total + 1, Category::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $category = Category::factory()->make();

        // When
        $response = $this->post(route('categories.store'), $category->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $category = Category::factory()->make();

        // When
        $response = $this->post(route('categories.store'), $category->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Category::all()->count();

        $empty = new Category;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('categories.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $category = Category::factory()->make([$field => null]);

        // When
        $response = $this->post(route('categories.store'), $category->toArray());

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
        $category = Category::factory()->create();

        // When
        $response = $this->get(route('categories.show', $category));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $category = Category::factory()->create();

        // When
        $response = $this->get(route('categories.show', $category));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $category = Category::factory()->create();

        // When
        $response = $this->get(route('categories.show', $category));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $category = Category::factory()->create();

        // When
        $response = $this->get(route('categories.edit', $category), $category->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$category->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $category = Category::factory()->create();

        // When
        $response = $this->get(route('categories.edit', $category), $category->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $category = Category::factory()->create();

        // When
        $response = $this->get(route('categories.edit', $category), $category->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $category = Category::factory()->create();
        $category->name = 'Updated';

        // When
        $this->put(route('categories.update', $category), $category->toArray());

        // Then
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => $category->name]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $category = Category::factory()->create();
        $category->name = 'Updated';

        // When
        $response = $this->put(route('categories.update', $category), $category->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $category = Category::factory()->create();
        $category->name = 'Updated';

        // When
        $response = $this->put(route('categories.update', $category), $category->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $category = Category::factory()->create();
        $empty = new Category;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('categories.update', $category), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $category = Category::factory()->create();
        $category->$field = null;

        // When
        $response = $this->put(route('categories.update', $category), $category->toArray());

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
        $category = Category::factory()->create();

        // When
        $this->delete(route('categories.destroy', $category));

        // Then
        $this->assertDatabaseMissing('categories', $category->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $category = Category::factory()->create();

        // When
        $response = $this->delete(route('categories.destroy', $category));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $category = Category::factory()->create();

        // When
        $response = $this->delete(route('categories.destroy', $category));

        // Then
        $response->assertRedirect(route('login'));
    }
}

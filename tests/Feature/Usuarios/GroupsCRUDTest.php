<?php

namespace Tests\Feature\Usuarios;

use App\Models\Group;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class GroupsCRUDTest extends TestCase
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
        $group = Group::factory()->create();

        // When
        $response = $this->get(route('groups.index'));

        // Then
        $response->assertSuccessful()->assertSee($group->name);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('groups.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('groups.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('groups.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New group'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('groups.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('groups.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $group = Group::factory()->make();
        $total = Group::all()->count();

        // When
        $this->post(route('groups.store'), $group->toArray());

        // Then
        $this->assertEquals($total + 1, Group::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $group = Group::factory()->make();

        // When
        $response = $this->post(route('groups.store'), $group->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $group = Group::factory()->make();

        // When
        $response = $this->post(route('groups.store'), $group->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Group::all()->count();

        $empty = new Group;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('groups.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $group = Group::factory()->make([$field => null]);

        // When
        $response = $this->post(route('groups.store'), $group->toArray());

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
        $group = Group::factory()->create();

        // When
        $response = $this->get(route('groups.show', $group));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $group = Group::factory()->create();

        // When
        $response = $this->get(route('groups.show', $group));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $group = Group::factory()->create();

        // When
        $response = $this->get(route('groups.show', $group));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $group = Group::factory()->create();

        // When
        $response = $this->get(route('groups.edit', $group), $group->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$group->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $group = Group::factory()->create();

        // When
        $response = $this->get(route('groups.edit', $group), $group->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $group = Group::factory()->create();

        // When
        $response = $this->get(route('groups.edit', $group), $group->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $group = Group::factory()->create();
        $group->name = 'Updated';

        // When
        $this->put(route('groups.update', $group), $group->toArray());

        // Then
        $this->assertDatabaseHas('groups', ['id' => $group->id, 'name' => $group->name]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $group = Group::factory()->create();
        $group->name = 'Updated';

        // When
        $response = $this->put(route('groups.update', $group), $group->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $group = Group::factory()->create();
        $group->name = 'Updated';

        // When
        $response = $this->put(route('groups.update', $group), $group->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $group = Group::factory()->create();
        $empty = new Group;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('groups.update', $group), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $group = Group::factory()->create();
        $group->$field = null;

        // When
        $response = $this->put(route('groups.update', $group), $group->toArray());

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
        $group = Group::factory()->create();

        // When
        $this->delete(route('groups.destroy', $group));

        // Then
        $this->assertDatabaseMissing('groups', $group->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $group = Group::factory()->create();

        // When
        $response = $this->delete(route('groups.destroy', $group));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $group = Group::factory()->create();

        // When
        $response = $this->delete(route('groups.destroy', $group));

        // Then
        $response->assertRedirect(route('login'));
    }
}

<?php

namespace Tests\Feature\Usuarios;

use App\Models\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class RolesCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'name', 'description',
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
        $role = Role::factory()->create();

        // When
        $response = $this->get(route('roles.index'));

        // Then
        $response->assertSuccessful()->assertSee($role->name);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('roles.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('roles.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('roles.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New role'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('roles.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('roles.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $role = Role::factory()->make();
        $total = Role::all()->count();

        // When
        $this->post(route('roles.store'), $role->toArray());

        // Then
        $this->assertEquals($total + 1, Role::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $role = Role::factory()->make();

        // When
        $response = $this->post(route('roles.store'), $role->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $role = Role::factory()->make();

        // When
        $response = $this->post(route('roles.store'), $role->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Role::all()->count();

        $empty = new Role;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('roles.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $role = Role::factory()->make([$field => null]);

        // When
        $response = $this->post(route('roles.store'), $role->toArray());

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
        $role = Role::factory()->create();

        // When
        $response = $this->get(route('roles.show', $role));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $role = Role::factory()->create();

        // When
        $response = $this->get(route('roles.show', $role));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $role = Role::factory()->create();

        // When
        $response = $this->get(route('roles.show', $role));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $role = Role::factory()->create();

        // When
        $response = $this->get(route('roles.edit', $role), $role->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$role->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $role = Role::factory()->create();

        // When
        $response = $this->get(route('roles.edit', $role), $role->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $role = Role::factory()->create();

        // When
        $response = $this->get(route('roles.edit', $role), $role->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $role = Role::factory()->create();
        $role->name = 'Updated';

        // When
        $this->put(route('roles.update', $role), $role->toArray());

        // Then
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => $role->name]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $role = Role::factory()->create();
        $role->name = 'Updated';

        // When
        $response = $this->put(route('roles.update', $role), $role->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $role = Role::factory()->create();
        $role->name = 'Updated';

        // When
        $response = $this->put(route('roles.update', $role), $role->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $role = Role::factory()->create();
        $empty = new Role;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('roles.update', $role), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $role = Role::factory()->create();
        $role->$field = null;

        // When
        $response = $this->put(route('roles.update', $role), $role->toArray());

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
        $role = Role::factory()->create();

        // When
        $this->delete(route('roles.destroy', $role));

        // Then
        $this->assertDatabaseMissing('roles', $role->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $role = Role::factory()->create();

        // When
        $response = $this->delete(route('roles.destroy', $role));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $role = Role::factory()->create();

        // When
        $response = $this->delete(route('roles.destroy', $role));

        // Then
        $response->assertRedirect(route('login'));
    }
}

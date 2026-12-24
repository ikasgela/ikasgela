<?php

namespace Tests\Feature\Estructura;

use App\Models\Organization;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class OrganizationsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'name', 'seats',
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
        $organization = Organization::factory()->create();

        // When
        $response = $this->get(route('organizations.index'));

        // Then
        $response->assertSuccessful()->assertSee($organization->name);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('organizations.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('organizations.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('organizations.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New organization'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('organizations.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('organizations.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $organization = Organization::factory()->make();
        $total = Organization::all()->count();

        // When
        $this->post(route('organizations.store'), $organization->toArray());

        // Then
        $this->assertEquals($total + 1, Organization::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $organization = Organization::factory()->make();

        // When
        $response = $this->post(route('organizations.store'), $organization->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $organization = Organization::factory()->make();

        // When
        $response = $this->post(route('organizations.store'), $organization->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Organization::all()->count();

        $empty = new Organization;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('organizations.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $organization = Organization::factory()->make([$field => null]);

        // When
        $response = $this->post(route('organizations.store'), $organization->toArray());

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
        $organization = Organization::factory()->create();

        // When
        $response = $this->get(route('organizations.show', $organization));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->get(route('organizations.show', $organization));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->get(route('organizations.show', $organization));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->get(route('organizations.edit', $organization), $organization->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$organization->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->get(route('organizations.edit', $organization), $organization->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->get(route('organizations.edit', $organization), $organization->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $organization = Organization::factory()->create();
        $organization->name = 'Updated';

        // When
        $this->put(route('organizations.update', $organization), $organization->toArray());

        // Then
        $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => $organization->name]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $organization = Organization::factory()->create();
        $organization->name = 'Updated';

        // When
        $response = $this->put(route('organizations.update', $organization), $organization->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $organization = Organization::factory()->create();
        $organization->name = 'Updated';

        // When
        $response = $this->put(route('organizations.update', $organization), $organization->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $organization = Organization::factory()->create();
        $empty = new Organization;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('organizations.update', $organization), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $organization = Organization::factory()->create();
        $organization->$field = null;

        // When
        $response = $this->put(route('organizations.update', $organization), $organization->toArray());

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
        $organization = Organization::factory()->create();

        // When
        $this->delete(route('organizations.destroy', $organization));

        // Then
        $this->assertDatabaseMissing('organizations', $organization->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->delete(route('organizations.destroy', $organization));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->delete(route('organizations.destroy', $organization));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_toggle_registration_open()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $organization = Organization::factory()->create(['registration_open' => false]);

        // When
        $this->post(route('organizations.toggle.registration_open', $organization));

        // Then
        $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'registration_open' => true]);
    }

    public function test_not_admin_not_toggle_registration_open()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->post(route('organizations.toggle.registration_open', $organization));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_toggle_registration_open()
    {
        // Auth
        // Given
        $organization = Organization::factory()->create();

        // When
        $response = $this->post(route('organizations.toggle.registration_open', $organization));

        // Then
        $response->assertRedirect(route('login'));
    }
}

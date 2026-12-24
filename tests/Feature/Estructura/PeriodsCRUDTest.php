<?php

namespace Tests\Feature\Estructura;

use App\Models\Period;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class PeriodsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'name', 'organization_id',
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
        $period = Period::factory()->create();

        // When
        $response = $this->get(route('periods.index'));

        // Then
        $response->assertSuccessful()->assertSee($period->name);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('periods.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('periods.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('periods.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New period'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('periods.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('periods.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $period = Period::factory()->make();
        $total = Period::all()->count();

        // When
        $this->post(route('periods.store'), $period->toArray());

        // Then
        $this->assertEquals($total + 1, Period::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $period = Period::factory()->make();

        // When
        $response = $this->post(route('periods.store'), $period->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $period = Period::factory()->make();

        // When
        $response = $this->post(route('periods.store'), $period->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Period::all()->count();

        $empty = new Period;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('periods.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $period = Period::factory()->make([$field => null]);

        // When
        $response = $this->post(route('periods.store'), $period->toArray());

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
        $period = Period::factory()->create();

        // When
        $response = $this->get(route('periods.show', $period));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $period = Period::factory()->create();

        // When
        $response = $this->get(route('periods.show', $period));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $period = Period::factory()->create();

        // When
        $response = $this->get(route('periods.show', $period));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $period = Period::factory()->create();

        // When
        $response = $this->get(route('periods.edit', $period), $period->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$period->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $period = Period::factory()->create();

        // When
        $response = $this->get(route('periods.edit', $period), $period->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $period = Period::factory()->create();

        // When
        $response = $this->get(route('periods.edit', $period), $period->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $period = Period::factory()->create();
        $period->name = 'Updated';

        // When
        $this->put(route('periods.update', $period), $period->toArray());

        // Then
        $this->assertDatabaseHas('periods', ['id' => $period->id, 'name' => $period->name]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $period = Period::factory()->create();
        $period->name = 'Updated';

        // When
        $response = $this->put(route('periods.update', $period), $period->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $period = Period::factory()->create();
        $period->name = 'Updated';

        // When
        $response = $this->put(route('periods.update', $period), $period->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $period = Period::factory()->create();
        $empty = new Period;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('periods.update', $period), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $period = Period::factory()->create();
        $period->$field = null;

        // When
        $response = $this->put(route('periods.update', $period), $period->toArray());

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
        $period = Period::factory()->create();

        // When
        $this->delete(route('periods.destroy', $period));

        // Then
        $this->assertDatabaseMissing('periods', $period->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $period = Period::factory()->create();

        // When
        $response = $this->delete(route('periods.destroy', $period));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $period = Period::factory()->create();

        // When
        $response = $this->delete(route('periods.destroy', $period));

        // Then
        $response->assertRedirect(route('login'));
    }
}

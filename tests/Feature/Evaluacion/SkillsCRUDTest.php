<?php

namespace Tests\Feature\Evaluacion;

use App\Models\Skill;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class SkillsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'name', 'curso_id',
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
        $skill = Skill::factory()->create();
        session(['filtrar_curso_actual' => $skill->curso_id]);

        // When
        $response = $this->get(route('skills.index'));

        // Then
        $response->assertSuccessful()->assertSee($skill->name);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('skills.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('skills.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('skills.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New skill'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('skills.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('skills.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $skill = Skill::factory()->make();
        $total = Skill::all()->count();

        // When
        $this->post(route('skills.store'), $skill->toArray());

        // Then
        $this->assertEquals($total + 1, Skill::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $skill = Skill::factory()->make();

        // When
        $response = $this->post(route('skills.store'), $skill->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $skill = Skill::factory()->make();

        // When
        $response = $this->post(route('skills.store'), $skill->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Skill::all()->count();

        $empty = new Skill;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('skills.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $skill = Skill::factory()->make([$field => null]);

        // When
        $response = $this->post(route('skills.store'), $skill->toArray());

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
        $skill = Skill::factory()->create();

        // When
        $response = $this->get(route('skills.show', $skill));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $skill = Skill::factory()->create();

        // When
        $response = $this->get(route('skills.show', $skill));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $skill = Skill::factory()->create();

        // When
        $response = $this->get(route('skills.show', $skill));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $skill = Skill::factory()->create();

        // When
        $response = $this->get(route('skills.edit', $skill), $skill->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$skill->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $skill = Skill::factory()->create();

        // When
        $response = $this->get(route('skills.edit', $skill), $skill->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $skill = Skill::factory()->create();

        // When
        $response = $this->get(route('skills.edit', $skill), $skill->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $skill = Skill::factory()->create();
        sleep(2);
        $skill->name = 'Updated';
        // When
        $this->put(route('skills.update', $skill), $skill->toArray());

        // Then
        $this->assertDatabaseHas('skills', ['id' => $skill->id, 'name' => $skill->name]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $skill = Skill::factory()->create();

        // When
        $skill->name = 'Updated';
        $response = $this->put(route('skills.update', $skill), $skill->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $skill = Skill::factory()->create();

        // When
        $skill->name = 'Updated';
        $response = $this->put(route('skills.update', $skill), $skill->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $skill = Skill::factory()->create();
        $empty = new Skill;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('skills.update', $skill), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $skill = Skill::factory()->create();

        // When
        $skill->$field = null;
        $response = $this->put(route('skills.update', $skill), $skill->toArray());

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
        $skill = Skill::factory()->create();

        // When
        $this->delete(route('skills.destroy', $skill));

        // Then
        $this->assertDatabaseMissing('skills', $skill->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $skill = Skill::factory()->create();

        // When
        $response = $this->delete(route('skills.destroy', $skill));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $skill = Skill::factory()->create();

        // When
        $response = $this->delete(route('skills.destroy', $skill));

        // Then
        $response->assertRedirect(route('login'));
    }
}

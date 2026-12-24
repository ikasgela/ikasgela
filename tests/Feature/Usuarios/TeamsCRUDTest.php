<?php

namespace Tests\Feature\Usuarios;

use App\Models\Curso;
use App\Models\Group;
use App\Models\Team;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class TeamsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'name', 'group_id',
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
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);

        $team = Team::factory()->create();
        $team->group->cursos()->attach($curso);

        // When
        $response = $this->get(route('teams.index'));

        // Then
        $response->assertSuccessful()->assertSee($team->name);
    }

    public function test_not_admin_profesor_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('teams.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('teams.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('teams.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New team'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('teams.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('teams.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $team = Team::factory()->make();
        $total = Team::all()->count();

        // When
        $this->post(route('teams.store'), $team->toArray());

        // Then
        $this->assertEquals($total + 1, Team::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $team = Team::factory()->make();

        // When
        $response = $this->post(route('teams.store'), $team->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $team = Team::factory()->make();

        // When
        $response = $this->post(route('teams.store'), $team->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Team::all()->count();

        $empty = new Team;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('teams.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $team = Team::factory()->make([$field => null]);

        // When
        $response = $this->post(route('teams.store'), $team->toArray());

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
        $team = Team::factory()->create();

        // When
        $response = $this->get(route('teams.show', $team));

        // Then
        $response->assertSuccessful()->assertSee($team->name);
    }

    public function test_not_admin_profesor_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $team = Team::factory()->create();

        // When
        $response = $this->get(route('teams.show', $team));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $team = Team::factory()->create();

        // When
        $response = $this->get(route('teams.show', $team));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $team = Team::factory()->create();

        // When
        $response = $this->get(route('teams.edit', $team), $team->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$team->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $team = Team::factory()->create();

        // When
        $response = $this->get(route('teams.edit', $team), $team->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $team = Team::factory()->create();

        // When
        $response = $this->get(route('teams.edit', $team), $team->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $team = Team::factory()->create();
        $team->name = 'Updated';

        // When
        $this->put(route('teams.update', $team), $team->toArray());

        // Then
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => $team->name]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $team = Team::factory()->create();
        $team->name = 'Updated';

        // When
        $response = $this->put(route('teams.update', $team), $team->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $team = Team::factory()->create();
        $team->name = 'Updated';

        // When
        $response = $this->put(route('teams.update', $team), $team->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $team = Team::factory()->create();
        $empty = new Team;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('teams.update', $team), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $team = Team::factory()->create();
        $team->$field = null;

        // When
        $response = $this->put(route('teams.update', $team), $team->toArray());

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
        $team = Team::factory()->create();

        // When
        $this->delete(route('teams.destroy', $team));

        // Then
        $this->assertDatabaseMissing('teams', $team->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $team = Team::factory()->create();

        // When
        $response = $this->delete(route('teams.destroy', $team));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $team = Team::factory()->create();

        // When
        $response = $this->delete(route('teams.destroy', $team));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_duplicate_name_fails()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given: create a group (using standard factory without curso_id)
        $group = Group::factory()->create();
        $existing = Team::factory()->create([
            'group_id' => $group->id,
            'name' => 'Mi Equipo',
            'slug' => 'mi-equipo',
        ]);

        // When: try to store another team with the same name (same slug) in the same group
        $response = $this->post(route('teams.store'), [
            'group_id' => $group->id,
            'name' => 'Mi Equipo',
        ]);

        // Then: validation fails with unique name error
        $response->assertSessionHasErrors(['name']);
    }

    public function test_get_full_name_sin_group()
    {
        $team = Team::factory()->create(['name' => 'Equipo A']);

        $t = Team::find($team->id);

        $this->assertEquals('Equipo A', $t->full_name);
    }

    public function test_get_pretty_name_sin_group()
    {
        $team = Team::factory()->create(['name' => 'Equipo B']);

        $t = Team::find($team->id);

        $this->assertEquals('Equipo B', $t->pretty_name);
    }
}

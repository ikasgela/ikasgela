<?php

namespace Tests\Feature\Recursos\IntellijProjects;

use App\Models\IntellijProject;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class IntellijProjectsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'repositorio', 'titulo', 'host',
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
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->get(route('intellij_projects.index'));

        // Then
        $response->assertSuccessful()->assertSee($intellij_project->repositorio);
    }

    public function test_index_admin_filtro()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->post(route('intellij_projects.index.filtro', ['curso_id' => $intellij_project->curso_id]));

        // Then
        $response->assertSuccessful()->assertSee($intellij_project->repositorio);
    }

    public function test_not_admin_profesor_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('intellij_projects.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('intellij_projects.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        // When
        $response = $this->get(route('intellij_projects.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New IntelliJ project'), __('Save')]);
    }

    public function test_not_admin_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('intellij_projects.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('intellij_projects.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $intellij_project = IntellijProject::factory()->make();
        $total = IntellijProject::all()->count();

        // When
        $this->post(route('intellij_projects.store'), $intellij_project->toArray());

        // Then
        $this->assertCount($total + 1, IntellijProject::all());
    }

    public function test_not_admin_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $intellij_project = IntellijProject::factory()->make();

        // When
        $response = $this->post(route('intellij_projects.store'), $intellij_project->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $intellij_project = IntellijProject::factory()->make();

        // When
        $response = $this->post(route('intellij_projects.store'), $intellij_project->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $total = IntellijProject::all()->count();

        $empty = new IntellijProject;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $this->post(route('intellij_projects.store'), $empty->toArray());

        // Then
        $this->assertCount($total + 1, IntellijProject::all());
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $intellij_project = IntellijProject::factory()->make([$field => null]);

        // When
        $response = $this->post(route('intellij_projects.store'), $intellij_project->toArray());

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
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->get(route('intellij_projects.show', $intellij_project));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('IntelliJ project'), $intellij_project->titulo]);
    }

    public function test_not_admin_profesor_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->get(route('intellij_projects.show', $intellij_project));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Auth
        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->get(route('intellij_projects.show', $intellij_project));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->get(route('intellij_projects.edit', $intellij_project), $intellij_project->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$intellij_project->repositorio, $intellij_project->slug, __('Save')]);
    }

    public function test_not_admin_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->get(route('intellij_projects.edit', $intellij_project), $intellij_project->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->get(route('intellij_projects.edit', $intellij_project), $intellij_project->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $intellij_project = IntellijProject::factory()->create();
        $intellij_project->repositorio = 'Updated';

        // When
        $this->put(route('intellij_projects.update', $intellij_project), $intellij_project->toArray());

        // Then
        $this->assertDatabaseHas('intellij_projects', ['id' => $intellij_project->id, 'repositorio' => $intellij_project->repositorio]);
    }

    public function test_not_admin_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $intellij_project = IntellijProject::factory()->create();
        $intellij_project->repositorio = 'Updated';

        // When
        $response = $this->put(route('intellij_projects.update', $intellij_project), $intellij_project->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $intellij_project = IntellijProject::factory()->create();
        $intellij_project->repositorio = 'Updated';

        // When
        $response = $this->put(route('intellij_projects.update', $intellij_project), $intellij_project->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $intellij_project = IntellijProject::factory()->create();
        $empty = new IntellijProject;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('intellij_projects.update', $intellij_project), $empty->toArray());

        // Then
        $response->assertSessionDoesntHaveErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $intellij_project = IntellijProject::factory()->create();
        $intellij_project->$field = null;

        // When
        $response = $this->put(route('intellij_projects.update', $intellij_project), $intellij_project->toArray());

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

        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $this->delete(route('intellij_projects.destroy', $intellij_project));

        // Then
        $this->assertDatabaseMissing('intellij_projects', $intellij_project->toArray());
    }

    public function test_not_admin_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->delete(route('intellij_projects.destroy', $intellij_project));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $intellij_project = IntellijProject::factory()->create();

        // When
        $response = $this->delete(route('intellij_projects.destroy', $intellij_project));

        // Then
        $response->assertRedirect(route('login'));
    }
}

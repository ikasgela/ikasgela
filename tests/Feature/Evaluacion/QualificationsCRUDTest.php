<?php

namespace Tests\Feature\Evaluacion;

use App\Models\Qualification;
use App\Models\Skill;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class QualificationsCRUDTest extends TestCase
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
        $qualification = Qualification::factory()->create();
        session(['filtrar_curso_actual' => $qualification->curso_id]);

        // When
        $response = $this->get(route('qualifications.index'));

        // Then
        $response->assertSuccessful()->assertSee($qualification->name);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('qualifications.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('qualifications.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('qualifications.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New qualification'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('qualifications.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('qualifications.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->make();
        $total = Qualification::all()->count();

        // When
        $this->post(route('qualifications.store'), $qualification->toArray());

        // Then
        $this->assertEquals($total + 1, Qualification::all()->count());
    }

    public function test_store_with_skills()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->make();
        $skill1 = Skill::factory()->create();
        $skill2 = Skill::factory()->create();

        $extra = [
            'skills_seleccionados' => [
                $skill1->id, $skill2->id,
            ],
            'percentage_' . $skill1->id => 60,
            'percentage_' . $skill2->id => 40,
        ];

        // When
        $this->post(route('qualifications.store'), array_merge($qualification->toArray(), $extra));

        // Then
        $guardado = Qualification::orderBy('id', 'desc')->first();
        $this->assertCount(2, $guardado->skills);
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $qualification = Qualification::factory()->make();

        // When
        $response = $this->post(route('qualifications.store'), $qualification->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $qualification = Qualification::factory()->make();

        // When
        $response = $this->post(route('qualifications.store'), $qualification->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Qualification::all()->count();

        $empty = new Qualification;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('qualifications.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->make([$field => null]);

        // When
        $response = $this->post(route('qualifications.store'), $qualification->toArray());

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
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->get(route('qualifications.show', $qualification));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->get(route('qualifications.show', $qualification));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->get(route('qualifications.show', $qualification));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->get(route('qualifications.edit', $qualification), $qualification->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$qualification->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->get(route('qualifications.edit', $qualification), $qualification->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->get(route('qualifications.edit', $qualification), $qualification->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->create();
        $qualification->name = 'Updated';

        // When
        $this->put(route('qualifications.update', $qualification), $qualification->toArray());

        // Then
        $this->assertDatabaseHas('qualifications', ['id' => $qualification->id, 'name' => $qualification->name]);
    }

    public function test_update_with_skills()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->create();
        $qualification->name = 'Updated';
        $skill1 = Skill::factory()->create();
        $skill2 = Skill::factory()->create();

        $extra = [
            'skills_seleccionados' => [
                $skill1->id, $skill2->id,
            ],
            'percentage_' . $skill1->id => 60,
            'percentage_' . $skill2->id => 40,
        ];

        // When
        $this->put(route('qualifications.update', $qualification), array_merge($qualification->toArray(), $extra));

        // Then
        $this->assertCount(2, $qualification->skills);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $qualification = Qualification::factory()->create();
        $qualification->name = 'Updated';

        // When
        $response = $this->put(route('qualifications.update', $qualification), $qualification->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $qualification = Qualification::factory()->create();
        $qualification->name = 'Updated';

        // When
        $response = $this->put(route('qualifications.update', $qualification), $qualification->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->create();
        $empty = new Qualification;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('qualifications.update', $qualification), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->create();
        $qualification->$field = null;

        // When
        $response = $this->put(route('qualifications.update', $qualification), $qualification->toArray());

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
        $qualification = Qualification::factory()->create();

        // When
        $this->delete(route('qualifications.destroy', $qualification));

        // Then
        $this->assertDatabaseMissing('qualifications', $qualification->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->delete(route('qualifications.destroy', $qualification));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->delete(route('qualifications.destroy', $qualification));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->create();
        $count = Qualification::count();

        // When
        $response = $this->post(route('qualifications.duplicar', $qualification));

        // Then
        $response->assertRedirect(route('qualifications.index'));
        $this->assertSame($count + 1, Qualification::count());
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->post(route('qualifications.duplicar', $qualification));

        // Then
        $response->assertForbidden();
    }

    public function test_reordenar_skills()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->create();
        $skill1 = Skill::factory()->create();
        $skill2 = Skill::factory()->create();
        $qualification->skills()->attach($skill1, ['orden' => 'a1']);
        $qualification->skills()->attach($skill2, ['orden' => 'a2']);

        // When
        $response = $this->post(route('qualifications.reordenar_skills', $qualification), [
            'a1' => 'a1',
            'a2' => 'a2',
        ]);

        // Then
        $response->assertRedirect();
    }

    public function test_not_auth_not_reordenar_skills()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $qualification = Qualification::factory()->create();

        // When
        $response = $this->post(route('qualifications.reordenar_skills', $qualification), []);

        // Then
        $response->assertForbidden();
    }

    public function test_index_filtro_mostrar_todos()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $qualification = Qualification::factory()->create();

        // When: POST with curso_id=-1 triggers the "show all" branch in FiltroCurso::filtrar_por_curso
        $response = $this->post(route('qualifications.index.filtro'), [
            'curso_id' => -1,
        ]);

        // Then
        $response->assertSuccessful();
    }
}

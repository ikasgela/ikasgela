<?php

namespace Tests\Feature\Recursos\RuleGroups;

use App\Models\RuleGroup;
use App\Models\Selector;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class RuleGroupsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'operador',
        'accion',
        'resultado',
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $selector = Selector::factory()->create();

        // When
        $response = $this->get(route('rule_groups.anyadir', $selector));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New rule group'), __('Save')]);
    }

    public function test_not_admin_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $selector = Selector::factory()->create();

        // When
        $response = $this->get(route('rule_groups.anyadir', $selector));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        $selector = Selector::factory()->create();

        // When
        $response = $this->get(route('rule_groups.anyadir', $selector));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->make();
        $total = RuleGroup::all()->count();

        // When
        $this->post(route('rule_groups.store'), $rule_group->toArray());

        // Then
        $this->assertEquals($total + 1, RuleGroup::all()->count());
    }

    public function test_not_admin_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule_group = RuleGroup::factory()->make();

        // When
        $response = $this->post(route('rule_groups.store'), $rule_group->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $rule_group = RuleGroup::factory()->make();

        // When
        $response = $this->post(route('rule_groups.store'), $rule_group->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_requires_operador()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->make(['operador' => null]);

        // When
        $response = $this->post(route('rule_groups.store'), $rule_group->toArray());

        // Then
        $response->assertSessionHasErrors('operador');
    }

    public function test_store_requires_accion()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->make(['accion' => null]);

        // When
        $response = $this->post(route('rule_groups.store'), $rule_group->toArray());

        // Then
        $response->assertSessionHasErrors('accion');
    }

    public function test_store_requires_resultado()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->make(['resultado' => null]);

        // When
        $response = $this->post(route('rule_groups.store'), $rule_group->toArray());

        // Then
        $response->assertSessionHasErrors('resultado');
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->get(route('rule_groups.edit', $rule_group));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Edit rule group'), __('Save')]);
    }

    public function test_not_admin_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->get(route('rule_groups.edit', $rule_group));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->get(route('rule_groups.edit', $rule_group));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->create(['operador' => 'and']);
        $rule_group->operador = 'or';

        // When
        $this->put(route('rule_groups.update', $rule_group), $rule_group->toArray());

        // Then
        $this->assertDatabaseHas('rule_groups', ['id' => $rule_group->id, 'operador' => 'or']);
    }

    public function test_not_admin_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->put(route('rule_groups.update', $rule_group), $rule_group->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->put(route('rule_groups.update', $rule_group), $rule_group->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_delete()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $this->delete(route('rule_groups.destroy', $rule_group));

        // Then
        $this->assertDatabaseMissing('rule_groups', ['id' => $rule_group->id]);
    }

    public function test_not_admin_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->delete(route('rule_groups.destroy', $rule_group));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->delete(route('rule_groups.destroy', $rule_group));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();
        $total = RuleGroup::all()->count();

        // When
        $this->post(route('rule_groups.duplicar', $rule_group));

        // Then
        $this->assertEquals($total + 1, RuleGroup::all()->count());
    }

    public function test_not_admin_profesor_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->post(route('rule_groups.duplicar', $rule_group));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->post(route('rule_groups.duplicar', $rule_group));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_index()
    {
        // Auth
        $this->actingAs($this->profesor);

        // When
        $response = $this->get(route('rule_groups.index'));

        // Then
        $response->assertNotFound();
    }

    public function test_show()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->get(route('rule_groups.show', $rule_group));

        // Then
        $response->assertNotFound();
    }
}

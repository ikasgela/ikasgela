<?php

namespace Tests\Feature\Recursos\Rules;

use App\Models\Rule;
use App\Models\RuleGroup;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class RulesCRUDTest extends TestCase
{
    use DatabaseTransactions;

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
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->get(route('rules.anyadir', $rule_group));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New rule'), __('Save')]);
    }

    public function test_not_admin_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->get(route('rules.anyadir', $rule_group));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        $rule_group = RuleGroup::factory()->create();

        // When
        $response = $this->get(route('rules.anyadir', $rule_group));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->make();
        $total = Rule::all()->count();

        // When
        $this->post(route('rules.store'), $rule->toArray());

        // Then
        $this->assertEquals($total + 1, Rule::all()->count());
    }

    public function test_not_admin_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule = Rule::factory()->make();

        // When
        $response = $this->post(route('rules.store'), $rule->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $rule = Rule::factory()->make();

        // When
        $response = $this->post(route('rules.store'), $rule->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_requires_propiedad()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->make(['propiedad' => null]);

        // When
        $response = $this->post(route('rules.store'), $rule->toArray());

        // Then
        $response->assertSessionHasErrors('propiedad');
    }

    public function test_store_requires_operador()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->make(['operador' => null]);

        // When
        $response = $this->post(route('rules.store'), $rule->toArray());

        // Then
        $response->assertSessionHasErrors('operador');
    }

    public function test_store_requires_valor()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->make(['valor' => null]);

        // When
        $response = $this->post(route('rules.store'), $rule->toArray());

        // Then
        $response->assertSessionHasErrors('valor');
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->get(route('rules.edit', $rule));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Edit rule'), __('Save')]);
    }

    public function test_not_admin_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->get(route('rules.edit', $rule));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->get(route('rules.edit', $rule));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->create(['propiedad' => 'puntuacion']);
        $rule->propiedad = 'intentos';

        // When
        $this->put(route('rules.update', $rule), $rule->toArray());

        // Then
        $this->assertDatabaseHas('rules', ['id' => $rule->id, 'propiedad' => 'intentos']);
    }

    public function test_not_admin_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->put(route('rules.update', $rule), $rule->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->put(route('rules.update', $rule), $rule->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_delete()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->create();

        // When
        $this->delete(route('rules.destroy', $rule));

        // Then
        $this->assertDatabaseMissing('rules', ['id' => $rule->id]);
    }

    public function test_not_admin_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->delete(route('rules.destroy', $rule));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->delete(route('rules.destroy', $rule));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->create();
        $total = Rule::all()->count();

        // When
        $this->post(route('rules.duplicar', $rule));

        // Then
        $this->assertEquals($total + 1, Rule::all()->count());
    }

    public function test_not_admin_profesor_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->post(route('rules.duplicar', $rule));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->post(route('rules.duplicar', $rule));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_index()
    {
        // Auth
        $this->actingAs($this->profesor);

        // When
        $response = $this->get(route('rules.index'));

        // Then
        $response->assertNotFound();
    }

    public function test_show()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $rule = Rule::factory()->create();

        // When
        $response = $this->get(route('rules.show', $rule));

        // Then
        $response->assertNotFound();
    }
}

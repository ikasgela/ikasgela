<?php

namespace Tests\Feature\Recursos\TestResults;

use App\Models\TestResult;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class TestResultsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'titulo', 'num_preguntas', 'valor_correcta', 'valor_incorrecta',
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
        $test_result = TestResult::factory()->create([
            'plantilla' => true,
        ]);
        session(['filtrar_curso_actual' => $test_result->curso_id]);

        // When
        $response = $this->get(route('test_results.index'));

        // Then
        $response->assertSuccessful()->assertSee($test_result->titulo);
    }

    public function test_not_plantilla_not_index()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->create();
        session(['filtrar_curso_actual' => $test_result->curso_id]);

        // When
        $response = $this->get(route('test_results.index'));

        // Then
        $response->assertDontSee($test_result->titulo);
    }

    public function test_not_admin_profesor_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('test_results.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('test_results.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        // When
        $response = $this->get(route('test_results.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New test result'), __('Save')]);
    }

    public function test_not_admin_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('test_results.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('test_results.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->make();
        $total = TestResult::all()->count();

        // When
        $this->post(route('test_results.store'), $test_result->toArray());

        // Then
        $this->assertEquals($total + 1, TestResult::all()->count());
    }

    public function test_not_admin_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $test_result = TestResult::factory()->make();

        // When
        $response = $this->post(route('test_results.store'), $test_result->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $test_result = TestResult::factory()->make();

        // When
        $response = $this->post(route('test_results.store'), $test_result->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $total = TestResult::all()->count();

        $empty = new TestResult;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $this->post(route('test_results.store'), $empty->toArray());

        // Then
        $this->assertCount($total + 1, TestResult::all());
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->make([$field => null]);

        // When
        $response = $this->post(route('test_results.store'), $test_result->toArray());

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
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->get(route('test_results.show', $test_result));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Test result'), $test_result->titulo]);
    }

    public function test_not_admin_profesor_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->get(route('test_results.show', $test_result));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->get(route('test_results.show', $test_result));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->get(route('test_results.edit', $test_result), $test_result->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$test_result->titulo, __('Save')]);
    }

    public function test_not_admin_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->get(route('test_results.edit', $test_result), $test_result->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->get(route('test_results.edit', $test_result), $test_result->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->create();
        $test_result->titulo = 'Updated';

        // When
        $this->put(route('test_results.update', $test_result), $test_result->toArray());

        // Then
        $this->assertDatabaseHas('test_results', ['id' => $test_result->id, 'titulo' => $test_result->titulo]);
    }

    public function test_not_admin_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $test_result = TestResult::factory()->create();
        $test_result->titulo = 'Updated';

        // When
        $response = $this->put(route('test_results.update', $test_result), $test_result->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $test_result = TestResult::factory()->create();
        $test_result->titulo = 'Updated';

        // When
        $response = $this->put(route('test_results.update', $test_result), $test_result->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->create();
        $empty = new TestResult;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('test_results.update', $test_result), $empty->toArray());

        // Then
        $response->assertSessionDoesntHaveErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $test_result = TestResult::factory()->create();
        $test_result->$field = null;

        // When
        $response = $this->put(route('test_results.update', $test_result), $test_result->toArray());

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
        $test_result = TestResult::factory()->create();

        // When
        $this->delete(route('test_results.destroy', $test_result));

        // Then
        $this->assertDatabaseMissing('test_results', $test_result->toArray());
    }

    public function test_not_admin_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->delete(route('test_results.destroy', $test_result));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $test_result = TestResult::factory()->create();

        // When
        $response = $this->delete(route('test_results.destroy', $test_result));

        // Then
        $response->assertRedirect(route('login'));
    }
}

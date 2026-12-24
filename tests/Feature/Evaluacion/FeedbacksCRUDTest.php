<?php

namespace Tests\Feature\Evaluacion;

use App\Models\Actividad;
use App\Models\Feedback;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class FeedbacksCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'mensaje', 'comentable_id',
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
        $feedback = Feedback::factory()->create();
        setting_usuario(['curso_actual' => $feedback->comentable_id]);

        // When
        $response = $this->get(route('feedbacks.index'));

        // Then
        $response->assertSuccessful()->assertSee($feedback->titulo);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('feedbacks.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('feedbacks.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('feedbacks.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New course feedback message'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('feedbacks.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('feedbacks.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $feedback = Feedback::factory()->make();
        $total = Feedback::all()->count();

        // When
        $this->post(route('feedbacks.store'), $feedback->toArray());

        // Then
        $this->assertEquals($total + 1, Feedback::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $feedback = Feedback::factory()->make();

        // When
        $response = $this->post(route('feedbacks.store'), $feedback->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $feedback = Feedback::factory()->make();

        // When
        $response = $this->post(route('feedbacks.store'), $feedback->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = Feedback::all()->count();

        $empty = new Feedback;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('feedbacks.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $feedback = Feedback::factory()->make([$field => null]);

        // When
        $response = $this->post(route('feedbacks.store'), $feedback->toArray());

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
        $feedback = Feedback::factory()->create();

        // When
        $response = $this->get(route('feedbacks.show', $feedback));

        // Then
        $response->assertStatus(404);
    }

    public function test_not_admin_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $feedback = Feedback::factory()->create();

        // When
        $response = $this->get(route('feedbacks.show', $feedback));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $feedback = Feedback::factory()->create();

        // When
        $response = $this->get(route('feedbacks.show', $feedback));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $feedback = Feedback::factory()->create();

        // When
        $response = $this->get(route('feedbacks.edit', $feedback), $feedback->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$feedback->mensaje, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $feedback = Feedback::factory()->create();

        // When
        $response = $this->get(route('feedbacks.edit', $feedback), $feedback->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $feedback = Feedback::factory()->create();

        // When
        $response = $this->get(route('feedbacks.edit', $feedback), $feedback->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $feedback = Feedback::factory()->create();
        $feedback->mensaje = 'Updated';

        // When
        $this->put(route('feedbacks.update', $feedback), $feedback->toArray());

        // Then
        $this->assertDatabaseHas('feedback', ['id' => $feedback->id, 'mensaje' => $feedback->mensaje]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $feedback = Feedback::factory()->create();
        $feedback->mensaje = 'Updated';

        // When
        $response = $this->put(route('feedbacks.update', $feedback), $feedback->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $feedback = Feedback::factory()->create();
        $feedback->mensaje = 'Updated';

        // When
        $response = $this->put(route('feedbacks.update', $feedback), $feedback->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $feedback = Feedback::factory()->create();
        $empty = new Feedback;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('feedbacks.update', $feedback), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $feedback = Feedback::factory()->create();
        $feedback->$field = null;

        // When
        $response = $this->put(route('feedbacks.update', $feedback), $feedback->toArray());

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
        $feedback = Feedback::factory()->create();

        // When
        $this->delete(route('feedbacks.destroy', $feedback));

        // Then
        $this->assertDatabaseMissing('feedback', $feedback->toArray());
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $feedback = Feedback::factory()->create();

        // When
        $response = $this->delete(route('feedbacks.destroy', $feedback));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $feedback = Feedback::factory()->create();

        // When
        $response = $this->delete(route('feedbacks.destroy', $feedback));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_reordenar()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $a1 = Feedback::factory()->create();
        $a2 = Feedback::factory()->create();
        $orden1 = $a1->orden;
        $orden2 = $a2->orden;

        // When
        $this->post(route('feedbacks.reordenar', [$a1, $a2]));

        // Then
        $this->assertDatabaseHas('feedback', ['id' => $a1->id, 'orden' => $orden2]);
        $this->assertDatabaseHas('feedback', ['id' => $a2->id, 'orden' => $orden1]);
    }

    public function test_not_admin_not_reordenar()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $a1 = Feedback::factory()->create(['orden' => 1]);
        $a2 = Feedback::factory()->create(['orden' => 2]);

        // When
        $response = $this->post(route('feedbacks.reordenar', [$a1, $a2]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_reordenar()
    {
        // Auth
        // Given
        $a1 = Feedback::factory()->create(['orden' => 1]);
        $a2 = Feedback::factory()->create(['orden' => 2]);

        // When
        $response = $this->post(route('feedbacks.reordenar', [$a1, $a2]));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_save()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $feedback = Feedback::factory()->make();
        $count = Feedback::count();

        // When
        $this->post(route('feedbacks.save'), [
            'tipo' => 'curso',
            'curso_id' => $feedback->comentable_id,
            'titulo' => $feedback->titulo,
            'mensaje' => $feedback->mensaje,
        ]);

        // Then
        $this->assertSame($count + 1, Feedback::count());
    }

    public function test_profesor_not_save()
    {
        // Auth - not_admin (alumno+profesor+tutor) es profesor: puede usar feedbacks.save
        $this->actingAs($this->not_admin);

        // Given
        $feedback = Feedback::factory()->make();
        $count = Feedback::count();

        // When
        $response = $this->post(route('feedbacks.save'), [
            'tipo' => 'curso',
            'curso_id' => $feedback->comentable_id,
            'titulo' => $feedback->titulo,
            'mensaje' => $feedback->mensaje,
        ]);

        // Then
        $response->assertRedirect();
        $this->assertSame($count + 1, Feedback::count());
    }

    public function test_not_auth_not_save()
    {
        // Auth
        // Given
        $feedback = Feedback::factory()->make();

        // When
        $response = $this->post(route('feedbacks.save'), [
            'tipo' => 'curso',
            'curso_id' => $feedback->comentable_id,
            'titulo' => $feedback->titulo,
            'mensaje' => $feedback->mensaje,
        ]);

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create_actividad()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('feedbacks.create_actividad', $actividad));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New activity feedback message'), __('Save')]);
    }

    public function test_not_admin_not_create_actividad()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('feedbacks.create_actividad', $actividad));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create_actividad()
    {
        // Auth
        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('feedbacks.create_actividad', $actividad));

        // Then
        $response->assertRedirect(route('login'));
    }
}

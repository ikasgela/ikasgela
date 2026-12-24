<?php

namespace Tests\Feature\Profesor;

use App\Http\Middleware\UserLocale;
use App\Models\Curso;
use App\Models\Tarea;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Override;
use Tests\TestCase;

class TareaControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $curso = Curso::factory()->create();
        Cache::tags('user_' . $this->profesor->id)->put('curso_actual', $curso->id, config('ikasgela.eloquent_cache_time'));
        $tarea = Tarea::factory()->create();
        $tarea->user->cursos()->syncWithoutDetaching($curso);

        // When
        $response = $this->get(route('tareas.edit', $tarea));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Edit task'), __('Save')]);
    }

    public function test_not_admin_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->get(route('tareas.edit', $tarea));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->get(route('tareas.edit', $tarea));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $curso = Curso::factory()->create();
        Cache::tags('user_' . $this->profesor->id)->put('curso_actual', $curso->id, config('ikasgela.eloquent_cache_time'));
        $tarea = Tarea::factory()->create(['estado' => 10]);
        $tarea->user->cursos()->syncWithoutDetaching($curso);

        // When
        $response = $this->put(route('tareas.update', $tarea), ['estado' => 20]);

        // Then
        $this->assertDatabaseHas('tareas', ['id' => $tarea->id, 'estado' => 20]);
    }

    public function test_update_requires_estado()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $curso = Curso::factory()->create();
        Cache::tags('user_' . $this->profesor->id)->put('curso_actual', $curso->id, config('ikasgela.eloquent_cache_time'));
        $tarea = Tarea::factory()->create();
        $tarea->user->cursos()->syncWithoutDetaching($curso);

        // When
        $response = $this->put(route('tareas.update', $tarea), ['estado' => null]);

        // Then
        $response->assertSessionHasErrors('estado');
    }

    public function test_not_admin_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->put(route('tareas.update', $tarea), ['estado' => 10]);

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->put(route('tareas.update', $tarea), ['estado' => 10]);

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_destroy()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $tarea = Tarea::factory()->create();
        $tarea->user->cursos()->syncWithoutDetaching($curso);

        // When
        $this->delete(route('tareas.destroy', [$tarea->user, $tarea]));

        // Then
        $this->assertSoftDeleted('tareas', ['id' => $tarea->id]);
    }

    public function test_not_admin_profesor_not_destroy()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->delete(route('tareas.destroy', [$tarea->user, $tarea]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_destroy()
    {
        // Auth
        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->delete(route('tareas.destroy', [$tarea->user, $tarea]));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_borrar_multiple()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $this->alumno->cursos()->syncWithoutDetaching($curso);
        $tarea1 = Tarea::factory()->create(['user_id' => $this->alumno->id]);
        $tarea2 = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $this->delete(route('tareas.borrar_multiple', $this->alumno), ['asignadas' => [$tarea1->id, $tarea2->id]]);

        // Then
        $this->assertSoftDeleted('tareas', ['id' => $tarea1->id]);
        $this->assertSoftDeleted('tareas', ['id' => $tarea2->id]);
    }

    public function test_borrar_multiple_requires_asignadas()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $curso = Curso::factory()->create();
        Cache::tags('user_' . $this->profesor->id)->put('curso_actual', $curso->id, config('ikasgela.eloquent_cache_time'));
        $this->alumno->cursos()->syncWithoutDetaching($curso);
        $tarea = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->delete(route('tareas.borrar_multiple', $this->alumno), ['asignadas' => null]);

        // Then
        $response->assertSessionHasErrors('asignadas');
    }

    public function test_not_admin_profesor_not_borrar_multiple()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->delete(route('tareas.borrar_multiple', $tarea->user), ['asignadas' => [$tarea->id]]);

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_borrar_multiple()
    {
        // Auth
        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->delete(route('tareas.borrar_multiple', $tarea->user), ['asignadas' => [$tarea->id]]);

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_fecha_finalizacion_multiple()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $this->alumno->cursos()->syncWithoutDetaching($curso);
        $tarea = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->post(route('tareas.fecha_finalizacion_multiple', $this->alumno), [
            'asignadas' => [$tarea->id],
            'fecha_override' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        // Then
        $response->assertRedirect(route('profesor.tareas', ['user' => $this->alumno->id]));
    }

    public function test_fecha_finalizacion_multiple_requires_asignadas()
    {
        // Auth
        $this->actingAs($this->profesor);
        $this->withoutMiddleware(UserLocale::class);

        // Given
        $curso = Curso::factory()->create();
        Cache::tags('user_' . $this->profesor->id)->put('curso_actual', $curso->id, config('ikasgela.eloquent_cache_time'));
        $this->alumno->cursos()->syncWithoutDetaching($curso);
        $tarea = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->post(route('tareas.fecha_finalizacion_multiple', $this->alumno), [
            'asignadas' => null,
            'fecha_override' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        // Then
        $response->assertSessionHasErrors('asignadas');
    }

    public function test_not_admin_profesor_not_fecha_finalizacion_multiple()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $tarea = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->post(route('tareas.fecha_finalizacion_multiple', $this->alumno), [
            'asignadas' => [$tarea->id],
            'fecha_override' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_fecha_finalizacion_multiple()
    {
        // Auth
        // Given
        $tarea = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->post(route('tareas.fecha_finalizacion_multiple', $this->alumno), [
            'asignadas' => [$tarea->id],
            'fecha_override' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_borrar_multiple_activas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $this->alumno->cursos()->syncWithoutDetaching($curso);
        $tarea1 = Tarea::factory()->create(['user_id' => $this->alumno->id]);
        $tarea2 = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->delete(route('tareas.borrar_multiple_activas'), ['asignadas' => [$tarea1->id, $tarea2->id]]);

        // Then
        $this->assertSoftDeleted('tareas', ['id' => $tarea1->id]);
        $this->assertSoftDeleted('tareas', ['id' => $tarea2->id]);
        $response->assertRedirect(route('profesor.index'));
    }

    public function test_borrar_multiple_activas_requires_asignadas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // When
        $response = $this->delete(route('tareas.borrar_multiple_activas'), ['asignadas' => null]);

        // Then
        $response->assertSessionHasErrors('asignadas');
    }

    public function test_not_admin_profesor_not_borrar_multiple_activas()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->delete(route('tareas.borrar_multiple_activas'), ['asignadas' => [$tarea->id]]);

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_borrar_multiple_activas()
    {
        // Auth
        // Given
        $tarea = Tarea::factory()->create();

        // When
        $response = $this->delete(route('tareas.borrar_multiple_activas'), ['asignadas' => [$tarea->id]]);

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_fecha_finalizacion_multiple_activas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $this->alumno->cursos()->syncWithoutDetaching($curso);
        $tarea = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->post(route('tareas.fecha_finalizacion_multiple_activas'), [
            'asignadas' => [$tarea->id],
            'fecha_override' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        // Then
        $response->assertRedirect(route('profesor.index'));
    }

    public function test_fecha_finalizacion_multiple_activas_requires_asignadas()
    {
        // Auth
        $this->actingAs($this->profesor);

        // When
        $response = $this->post(route('tareas.fecha_finalizacion_multiple_activas'), [
            'asignadas' => null,
            'fecha_override' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        // Then
        $response->assertSessionHasErrors('asignadas');
    }

    public function test_not_admin_profesor_not_fecha_finalizacion_multiple_activas()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $tarea = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->post(route('tareas.fecha_finalizacion_multiple_activas'), [
            'asignadas' => [$tarea->id],
            'fecha_override' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_fecha_finalizacion_multiple_activas()
    {
        // Auth
        // Given
        $tarea = Tarea::factory()->create(['user_id' => $this->alumno->id]);

        // When
        $response = $this->post(route('tareas.fecha_finalizacion_multiple_activas'), [
            'asignadas' => [$tarea->id],
            'fecha_override' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        // Then
        $response->assertRedirect(route('login'));
    }
}

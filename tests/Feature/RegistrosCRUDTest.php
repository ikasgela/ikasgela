<?php

namespace Tests\Feature;

use App\Models\Curso;
use App\Models\Registro;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\App;
use Override;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Tests\TestCase;

class RegistrosCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'user_id', 'tarea_id', 'estado',
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();

        App::setLocale('es');
    }

    public function test_index()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $registro = Registro::factory()->create();

        // When
        $response = $this->get(route('registros.index'));

        // Then
        $response->assertSuccessful()->assertSee(Carbon::parse($registro->timestamp)->format('d/m/Y H:i:s'));
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('registros.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('registros.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_not_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $this->expectException(RouteNotFoundException::class);

        // When
        $this->get(route('registros.create'));

        // Then
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $registro = Registro::factory()->make();
        $total = Registro::all()->count();

        // When
        $this->post(route('registros.store'), $registro->toArray());

        // Then
        $this->assertEquals($total + 1, Registro::all()->count());
    }

    public function test_not_alumno_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_alumno_profesor);

        // Given
        $registro = Registro::factory()->make();

        // When
        $response = $this->post(route('registros.store'), $registro->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $registro = Registro::factory()->make();

        // When
        $response = $this->post(route('registros.store'), $registro->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $total = Registro::all()->count();

        $empty = new Registro;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('registros.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $registro = Registro::factory()->make([$field => null]);

        // When
        $response = $this->post(route('registros.store'), $registro->toArray());

        // Then
        $response->assertSessionHasErrors($field);
    }

    public function test_store_testing_not_required_fields()
    {
        foreach ($this->required as $field) {
            $this->storeRequires($field);
        }
    }

    public function test_not_show()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $this->expectException(RouteNotFoundException::class);

        // When
        $this->get(route('registros.show'));

        // Then
    }

    public function test_not_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $this->expectException(RouteNotFoundException::class);

        // When
        $this->get(route('registros.edit'));

        // Then
    }

    public function test_not_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $this->expectException(RouteNotFoundException::class);

        // When
        $this->put(route('registros.update'));

        // Then
    }

    public function test_delete()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $registro = Registro::factory()->create();

        // When
        $response = $this->delete(route('registros.destroy', $registro));

        // Then
        $response->assertNotFound();
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $registro = Registro::factory()->create();

        // When
        $response = $this->delete(route('registros.destroy', $registro));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $registro = Registro::factory()->create();

        // When
        $response = $this->delete(route('registros.destroy', $registro));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_index_con_filtro_user_id()
    {
        $this->actingAs($this->admin);

        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $user = User::factory()->create();

        $response = $this->get(route('registros.index', ['user_id' => $user->id]));

        $response->assertSuccessful();
    }

    public function test_index_con_filtro_user_id_negativo()
    {
        $this->actingAs($this->admin);

        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        session(['filtrar_user_actual' => $this->alumno->id]);

        $response = $this->get(route('registros.index', ['user_id' => -1]));

        $response->assertSuccessful();
    }

    public function test_index_con_sesion_filtrar_user()
    {
        $this->actingAs($this->admin);

        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);
        $user = User::factory()->create();
        session(['filtrar_user_actual' => $user->id]);

        $response = $this->get(route('registros.index'));

        $response->assertSuccessful();
    }
}

<?php

namespace Tests\Feature\Usuarios;

use App\Jobs\BorrarUsuario;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Override;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Tests\TestCase;

class UsersCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'name', 'email', 'roles_seleccionados',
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
        $user = User::factory()->create();

        // When
        $response = $this->get(route('users.index'));

        // Then
        $response->assertSuccessful()->assertSee($user->name);
    }

    public function test_not_admin_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('users.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('users.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        // When
        $response = $this->get(route('users.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New user'), __('Save')]);
    }

    public function test_not_admin_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        // When
        $response = $this->get(route('users.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('users.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        $rol_alumno = Role::create(['name' => 'alumno', 'description' => 'Alumno']);

        // Given
        $user = User::factory()->make();
        $total = User::all()->count();

        // When
        $this->post(route('users.store'), array_merge($user->toArray(), [
            'roles_seleccionados' => [$rol_alumno->id],
            'password' => '12345678',
        ]
        ));

        // Then
        $this->assertEquals($total + 1, User::all()->count());
    }

    public function test_not_admin_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $user = User::factory()->make();

        // When
        $response = $this->post(route('users.store'), $user->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $user = User::factory()->make();

        // When
        $response = $this->post(route('users.store'), $user->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $total = User::all()->count();

        $empty = new User;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->post(route('users.store'), array_merge($empty->toArray(), [
            'email' => fake()->unique()->userName . '@ikasgela.com',
            'password' => '12345678',
        ]
        ));

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->make([$field => null]);

        // When
        $response = $this->post(route('users.store'), $user->toArray());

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
        $this->get(route('users.show'));

        // Then
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->get(route('users.edit', $user), $user->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$user->name, __('Save')]);
    }

    public function test_not_admin_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->get(route('users.edit', $user), $user->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $user = User::factory()->create();

        // When
        $response = $this->get(route('users.edit', $user), $user->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();
        $user->name = 'Updated';

        $rol_admin = Role::create(['name' => 'admin', 'description' => 'Administrador']);
        $rol_alumno = Role::create(['name' => 'alumno', 'description' => 'Alumno']);
        $rol_profesor = Role::create(['name' => 'profesor', 'description' => 'Profesor']);
        $rol_tutor = Role::create(['name' => 'tutor', 'description' => 'Tutor']);

        // When
        $this->put(route('users.update', $user), array_merge($user->toArray(), [
            'roles_seleccionados' => [$rol_alumno->id],
        ]
        ));

        // Then
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => $user->name]);

        $this->assertDatabaseHas('role_user', ['user_id' => $user->id, 'role_id' => $rol_alumno->id]);

        $this->assertDatabaseMissing('role_user', ['user_id' => $user->id, 'role_id' => $rol_admin->id]);
        $this->assertDatabaseMissing('role_user', ['user_id' => $user->id, 'role_id' => $rol_profesor->id]);
        $this->assertDatabaseMissing('role_user', ['user_id' => $user->id, 'role_id' => $rol_tutor->id]);
    }

    public function test_not_admin_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $user = User::factory()->create();
        $user->name = 'Updated';

        // When
        $response = $this->put(route('users.update', $user), $user->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $user = User::factory()->create();
        $user->name = 'Updated';

        // When
        $response = $this->put(route('users.update', $user), $user->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();
        $empty = new User;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('users.update', $user), array_merge($empty->toArray(), [
            'email' => fake()->unique()->userName . '@ikasgela.com',
        ]
        ));

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();
        $user->$field = null;

        // When
        $response = $this->put(route('users.update', $user), $user->toArray());

        // Then
        $response->assertSessionHasErrors($field);
    }

    public function test_update_testing_not_required_fields()
    {
        foreach ($this->required as $field) {
            $this->updateRequires($field);
        }
    }

    public function test_not_admin_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->delete(route('users.destroy', $user));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $user = User::factory()->create();

        // When
        $response = $this->delete(route('users.destroy', $user));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_delete()
    {
        // Auth
        $this->actingAs($this->admin);
        Queue::fake();

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->delete(route('users.destroy', $user));

        // Then
        $response->assertRedirect();
        Queue::assertPushed(BorrarUsuario::class);
    }

    public function test_update_without_curso_actual()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();
        $rol_alumno = Role::create(['name' => 'alumno', 'description' => 'Alumno']);

        // When: update without providing curso_id → triggers setting()->forget('curso_actual')
        $response = $this->put(route('users.update', $user), [
            'name' => 'Test User',
            'email' => $user->email,
            'roles_seleccionados' => [$rol_alumno->id],
        ]);

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Test User']);
    }
}

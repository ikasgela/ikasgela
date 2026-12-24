<?php

namespace Tests\Feature\Usuarios;

use App\Jobs\BorrarUsuario;
use App\Models\Curso;
use App\Models\Milestone;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\TestCase;

class UsersExtraTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_toggle_help()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $initial = $this->alumno->tutorial;

        // When
        $response = $this->post(route('users.toggle_help'));

        // Then
        $response->assertRedirect();
        $this->alumno->refresh();
        $this->assertNotSame((bool) $initial, (bool) $this->alumno->tutorial);
    }

    public function test_not_auth_not_toggle_help()
    {
        // Auth (no user)
        // When
        $response = $this->post(route('users.toggle_help'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_password()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->get(route('users.password', $user));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Change password')]);
    }

    public function test_not_auth_not_password()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->get(route('users.password', $user));

        // Then
        $response->assertForbidden();
    }

    public function test_update_password()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->put(route('users.update.password', $user), [
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ]);

        // Then
        $response->assertRedirect();
    }

    public function test_not_auth_not_update_password()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->put(route('users.update.password', $user), [
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ]);

        // Then
        $response->assertForbidden();
    }

    public function test_limpiar_cache()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->post(route('users.limpiar_cache', $user));

        // Then
        $response->assertRedirect();
    }

    public function test_not_auth_not_limpiar_cache()
    {
        // Auth
        $this->actingAs($this->not_profesor_tutor);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->post(route('users.limpiar_cache', $user));

        // Then
        $response->assertForbidden();
    }

    public function test_manual_activation()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create(['email_verified_at' => null]);

        // When
        $response = $this->post(route('users.manual_activation'), [
            'user_id' => $user->id,
        ]);

        // Then
        $response->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_not_auth_not_manual_activation()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // When
        $response = $this->post(route('users.manual_activation'), [
            'user_id' => $this->alumno->id,
        ]);

        // Then
        $response->assertForbidden();
    }

    public function test_toggle_blocked()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create(['blocked_date' => null]);

        // When
        $response = $this->post(route('users.toggle_blocked'), [
            'user_id' => $user->id,
        ]);

        // Then
        $response->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->blocked_date);
    }

    public function test_not_auth_not_toggle_blocked()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->post(route('users.toggle_blocked'), [
            'user_id' => $user->id,
        ]);

        // Then
        $response->assertForbidden();
    }

    public function test_acciones_grupo_verify()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user1 = User::factory()->create(['email_verified_at' => null]);
        $user2 = User::factory()->create(['email_verified_at' => null]);

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'verify',
            'usuarios_seleccionados' => [$user1->id, $user2->id],
        ]);

        // Then
        $response->assertRedirect();
        $user1->refresh();
        $this->assertNotNull($user1->email_verified_at);
    }

    public function test_acciones_grupo_tag()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'tag',
            'usuarios_seleccionados' => [$user->id],
            'tags' => 'test-tag',
        ]);

        // Then
        $response->assertRedirect();
    }

    public function test_acciones_grupo_untag()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create(['tags' => 'a,b,c']);

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'untag',
            'usuarios_seleccionados' => [$user->id],
            'tags' => 'a,b',
        ]);

        // Then
        $response->assertRedirect();
        $user->refresh();
        $this->assertSame(['c'], $user->etiquetas());
    }

    public function test_acciones_grupo_untag_conserva_resto()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create(['tags' => 'avanzado,extra']);

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'untag',
            'usuarios_seleccionados' => [$user->id],
            'tags' => 'avanzado',
        ]);

        // Then
        $response->assertRedirect();
        $user->refresh();
        $this->assertSame(['extra'], $user->etiquetas());
    }

    public function test_acciones_grupo_enroll()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create();
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'enroll',
            'usuarios_seleccionados' => [$user->id],
            'curso_id' => $curso->id,
        ]);

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('curso_user', [
            'user_id' => $user->id,
            'curso_id' => $curso->id,
        ]);
    }

    public function test_not_auth_not_acciones_grupo()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'verify',
            'usuarios_seleccionados' => [$this->alumno->id],
        ]);

        // Then
        $response->assertForbidden();
    }

    public function test_acciones_grupo_block()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create(['blocked_date' => null]);

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'block',
            'usuarios_seleccionados' => [$user->id],
        ]);

        // Then
        $response->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->blocked_date);
    }

    public function test_acciones_grupo_unblock()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $user = User::factory()->create(['blocked_date' => now()]);

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'unblock',
            'usuarios_seleccionados' => [$user->id],
        ]);

        // Then
        $response->assertRedirect();
        $user->refresh();
        $this->assertNull($user->blocked_date);
    }

    public function test_acciones_grupo_delete()
    {
        // Auth
        $this->actingAs($this->admin);
        Queue::fake();

        // Given
        $user = User::factory()->create();

        // When
        $response = $this->post(route('users.acciones_grupo'), [
            'action' => 'delete',
            'usuarios_seleccionados' => [$user->id],
        ]);

        // Then
        $response->assertRedirect();
        Queue::assertPushed(BorrarUsuario::class);
    }

    // ---------------------------------------------------------------------------
    // User model — quick coverage wins
    // ---------------------------------------------------------------------------

    public function test_avatar_url_con_gravatar_email(): void
    {
        $user = User::factory()->create([
            'gravatar_email' => 'gravatar@example.com',
        ]);

        $url = $user->avatar_url();

        $hash = md5('gravatar@example.com');
        $this->assertStringContainsString($hash, $url);
    }

    public function test_has_any_role_con_string(): void
    {
        // Calling hasAnyRole with a plain string (non-array) hits the else branch
        $result = $this->alumno->hasAnyRole('alumno');

        $this->assertTrue($result);
    }

    public function test_milestones_relationship(): void
    {
        $curso = Curso::factory()->create();
        $milestone = Milestone::factory()->create(['curso_id' => $curso->id]);

        $this->alumno->milestones()->attach($milestone, ['nota' => 8.5]);

        $this->assertTrue($this->alumno->milestones->contains($milestone));
    }

    public function test_new_threads_count_con_curso(): void
    {
        $curso = Curso::factory()->create();

        // Just assert it returns an int (no threads = 0)
        $count = $this->alumno->newThreadsCount($curso);

        $this->assertIsInt($count);
    }
}

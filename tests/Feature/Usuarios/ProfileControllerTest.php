<?php

namespace Tests\Feature\Usuarios;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_show()
    {
        // Auth
        $this->actingAs($this->alumno);

        // When
        $response = $this->get(route('profile.show'));

        // Then
        $response->assertSuccessful()->assertSee(__('Profile'));
    }

    public function test_not_auth_not_show()
    {
        // When
        $response = $this->get(route('profile.show'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_password()
    {
        // Auth
        $this->actingAs($this->alumno);

        // When
        $response = $this->get(route('profile.password'));

        // Then
        $response->assertSuccessful()->assertSee(__('Password'));
    }

    public function test_not_auth_not_password()
    {
        // When
        $response = $this->get(route('profile.password'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_user()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $data = [
            'name' => 'NewName',
            'surname' => 'NewSurname',
            'gravatar_email' => null,
        ];

        // When
        $response = $this->put(route('profile.update.user'), $data);

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $this->alumno->id, 'name' => 'NewName', 'surname' => 'NewSurname']);
    }

    public function test_update_user_requires_name()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $data = ['name' => null, 'surname' => 'NewSurname'];

        // When
        $response = $this->put(route('profile.update.user'), $data);

        // Then
        $response->assertSessionHasErrors('name');
    }

    public function test_update_user_requires_surname()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $data = ['name' => 'NewName', 'surname' => null];

        // When
        $response = $this->put(route('profile.update.user'), $data);

        // Then
        $response->assertSessionHasErrors('surname');
    }

    public function test_not_auth_not_update_user()
    {
        // When
        $response = $this->put(route('profile.update.user'), ['name' => 'Test', 'surname' => 'User']);

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_password()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $data = [
            'current' => 'secret',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ];

        // When
        $response = $this->put(route('profile.update.password'), $data);

        // Then
        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    public function test_update_password_fails_wrong_current()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $data = [
            'current' => 'wrongpassword',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ];

        // When
        $response = $this->put(route('profile.update.password'), $data);

        // Then
        $response->assertSessionHasErrors();
    }

    public function test_update_password_requires_current()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $data = [
            'current' => null,
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ];

        // When
        $response = $this->put(route('profile.update.password'), $data);

        // Then
        $response->assertSessionHasErrors('current');
    }

    public function test_not_auth_not_update_password()
    {
        // When
        $response = $this->put(route('profile.update.password'), []);

        // Then
        $response->assertRedirect(route('login'));
    }
}

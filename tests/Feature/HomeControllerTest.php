<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\View;
use Override;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_index_profesor_redirects_to_profesor()
    {
        // Auth
        $this->actingAs($this->profesor);

        // When
        $response = $this->get(route('portada'));

        // Then
        $response->assertRedirect(route('profesor.index'));
    }

    public function test_index_admin_redirects_to_admin()
    {
        // Auth
        $this->actingAs($this->admin);

        // When
        $response = $this->get(route('portada'));

        // Then
        $response->assertRedirect(route('admin.index'));
    }

    public function test_index_tutor_redirects_to_tutor()
    {
        // Auth
        $this->actingAs($this->tutor);

        // When
        $response = $this->get(route('portada'));

        // Then
        $response->assertRedirect(route('tutor.index'));
    }

    public function test_index_alumno_redirects_to_users_home()
    {
        // Auth
        $this->actingAs($this->alumno);

        // When
        $response = $this->get(route('portada'));

        // Then
        $response->assertRedirect(route('users.home'));
    }

    public function test_portada_as_admin_redirects_to_admin()
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('portada'));

        $response->assertRedirect(route('admin.index'));
    }

    public function test_index_guest_shows_welcome_view()
    {
        // No auth (guest) — share current_organization as the view expects it
        View::share('current_organization', null);

        $response = $this->get(route('portada'));

        $response->assertSuccessful();
    }
}

<?php

namespace Tests\Browser\Sitio;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserUiHelpers;
use Tests\DuskTestCase;

/**
 * Phase 4: Permission boundary tests.
 * Verifies that role-based middleware denies access (403) when
 * a user attempts to reach a route outside their role.
 */
class T9_PermisosAccesoTest extends DuskTestCase
{
    use BrowserUiHelpers;

    // --- Alumno cannot access admin/profesor routes ---

    public function test_alumno_no_accede_admin(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAs($browser, 'marc@ikasgela.com', '12345Abcde', 'users.home');

            $browser->visit(route('admin.index'));
            $browser->assertSee('403');
        });
    }

    public function test_alumno_no_accede_profesor(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('profesor.index'));
            $browser->assertSee('403');
        });
    }

    public function test_alumno_no_accede_gestion_usuarios(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('users.index'));
            $browser->assertSee('403');
        });
    }

    public function test_alumno_logout(): void
    {
        $this->browse(function (Browser $browser) {
            $this->logoutToPortada($browser);
        });
    }

    // --- Profesor cannot access admin-only or alumno-only routes ---

    public function test_profesor_no_accede_admin(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAs($browser, 'profesor@ikasgela.com', '12345Abcde', 'profesor.index');

            $browser->visit(route('admin.index'));
            $browser->assertSee('403');
        });
    }

    public function test_profesor_no_accede_escritorio_alumno(): void
    {
        $this->browse(function (Browser $browser) {
            // users.home is role:alumno only
            $browser->visit(route('users.home'));
            $browser->assertSee('403');
        });
    }

    public function test_profesor_logout(): void
    {
        $this->browse(function (Browser $browser) {
            $this->logoutToPortada($browser);
        });
    }

    // --- Tutor cannot access admin-only routes ---

    public function test_tutor_no_accede_admin(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAs($browser, 'tutor@ikasgela.com', '12345Abcde', 'tutor.index');

            $browser->visit(route('admin.index'));
            $browser->assertSee('403');
        });
    }

    public function test_tutor_no_accede_profesor(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('profesor.index'));
            $browser->assertSee('403');
        });
    }

    public function test_tutor_logout(): void
    {
        $this->browse(function (Browser $browser) {
            $this->logoutToPortada($browser);
        });
    }
}

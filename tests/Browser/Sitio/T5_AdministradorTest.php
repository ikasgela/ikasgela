<?php

namespace Tests\Browser\Sitio;

use App\Models\Milestone;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class T5_AdministradorTest extends DuskTestCase
{
    public function test_login()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('login'));
            $browser->type('email', 'admin@ikasgela.com');
            $browser->type('password', '12345Abcde');
            $browser->check('remember');
            $browser->press(__('Login'));
            $browser->assertRouteIs('admin.index');
            $browser->assertDontSee('Ignition');
            $browser->assertDontSee('403');
        });
    }

    // Actividades

    public function test_actividades_plantillas()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('actividades.plantillas'));
            $browser->assertRouteIs('actividades.plantillas');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Activities'));
        });
    }

    public function test_actividades_grafo_plantillas()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('actividades.plantillas.grafo'));
            $browser->assertRouteIs('actividades.plantillas.grafo');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Activity template graph'));
        });
    }

    public function test_actividades_clonador()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('intellij_projects.copia'));
            $browser->assertRouteIs('intellij_projects.copia');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Project cloner'));
        });
    }

    public function test_actividades_descargar()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('intellij_projects.descargar'));
            $browser->assertRouteIs('intellij_projects.descargar');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Download projects'));
        });
    }

    // Recursos

    public function test_recursos_markdown()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('markdown_texts.index'));
            $browser->assertRouteIs('markdown_texts.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Resources: Markdown texts'));
        });
    }

    public function test_recursos_youtube()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('youtube_videos.index'));
            $browser->assertRouteIs('youtube_videos.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Resources: YouTube videos'));
        });
    }

    public function test_recursos_enlaces()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('link_collections.index'));
            $browser->assertRouteIs('link_collections.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Resources: Link collections'));
        });
    }

    public function test_recursos_ficheros()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('file_resources.index'));
            $browser->assertRouteIs('file_resources.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Resources: Files'));
        });
    }

    public function test_recursos_cuestionarios()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('cuestionarios.index'));
            $browser->assertRouteIs('cuestionarios.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Questionnaires'));
        });
    }

    public function test_recursos_imagenes()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('file_uploads.index'));
            $browser->assertRouteIs('file_uploads.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Resources: Image uploads'));
        });
    }

    public function test_recursos_intellij()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('intellij_projects.index'));
            $browser->assertRouteIs('intellij_projects.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Resources: IntelliJ projects'));
        });
    }

    public function test_recursos_rubricas()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('rubrics.index'));
            $browser->assertRouteIs('rubrics.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Rubrics'));
        });
    }

    public function test_recursos_tests_results()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('test_results.index'));
            $browser->assertRouteIs('test_results.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Test results'));
        });
    }

    public function test_recursos_selectores()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('selectors.index'));
            $browser->assertRouteIs('selectors.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Selectors'));
        });
    }

    // Estructura

    public function test_estructura_organizaciones()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('organizations.index'));
            $browser->assertRouteIs('organizations.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Organizations'));
        });
    }

    public function test_estructura_periodos()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('periods.index'));
            $browser->assertRouteIs('periods.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Periods'));
        });
    }

    public function test_estructura_categorias()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('categories.index'));
            $browser->assertRouteIs('categories.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Categories'));
        });
    }

    public function test_estructura_cursos()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('cursos.index'));
            $browser->assertRouteIs('cursos.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Courses'));
        });
    }

    public function test_estructura_unidades()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('unidades.index'));
            $browser->assertRouteIs('unidades.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Units'));
        });
    }

    public function test_estructura_actividades()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('actividades.index'));
            $browser->assertRouteIs('actividades.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Activities'));
        });
    }

    // Usuarios

    public function test_usuarios_grupos()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('groups.index'));
            $browser->assertRouteIs('groups.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Groups'));
        });
    }

    public function test_usuarios_equipos()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('teams.index'));
            $browser->assertRouteIs('teams.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Teams'));
        });
    }

    public function test_usuarios_usuarios()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('users.index'));
            $browser->assertRouteIs('users.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Users'));
        });
    }

    public function test_usuarios_roles()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('roles.index'));
            $browser->assertRouteIs('roles.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Roles'));
        });
    }

    // Evaluación

    public function test_evaluacion_cualificaciones()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('qualifications.index'));
            $browser->assertRouteIs('qualifications.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Qualifications'));
        });
    }

    public function test_evaluacion_competencias()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('skills.index'));
            $browser->assertRouteIs('skills.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Skills'));
        });
    }

    public function test_evaluacion_feedback()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('feedbacks.index'));
            $browser->assertRouteIs('feedbacks.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Feedback messages'));
        });
    }

    public function test_evaluacion_evaluaciones()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('milestones.index'));
            $browser->assertRouteIs('milestones.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Milestones'));
        });
    }

    // Regresión: al guardar un milestone la página no debe volver a modo claro
    public function test_modo_oscuro_se_mantiene_al_guardar_milestone()
    {
        $milestone = Milestone::where('name', 'Primera evaluación')->first();

        $this->assertNotNull($milestone, 'Milestone sembrado no encontrado (¿falta seed?)');

        try {
            $this->browse(function (Browser $browser) use ($milestone) {
                // Asegurar sesión de admin (los tests previos pueden dejar la cookie remember)
                $browser->visit(route('milestones.edit', $milestone));

                if (str_contains($browser->driver->getCurrentURL(), route('login'))) {
                    // Tras el login el intended URL devuelve a la página de edición
                    $browser->type('email', 'admin@ikasgela.com')
                        ->type('password', '12345Abcde')
                        ->check('remember')
                        ->press(__('Login'));
                }

                $browser->visit(route('milestones.edit', $milestone));

                // Fijar modo oscuro (persistido en localStorage) y recargar la página de edición
                $browser->script('localStorage.setItem("theme", "dark")');
                $browser->visit(route('milestones.edit', $milestone))
                    ->assertScript('document.documentElement.getAttribute("data-bs-theme") === "dark"');

                // Modificar y guardar el milestone (el redirect es asíncrono: esperar al índice)
                $browser->type('name', 'Primera evaluación (editada)')
                    ->press(__('Save'))
                    ->waitForText('Primera evaluación (editada)')
                    ->assertRouteIs('milestones.index')
                    ->assertSee('Primera evaluación (editada)')
                    ->assertScript('document.documentElement.getAttribute("data-bs-theme") === "dark"')
                    ->assertDontSee('Ignition');
            });
        } finally {
            // Este test edita el milestone sembrado; restaurarlo para no
            // ensuciar el estado compartido (y hacer fallar la siguiente
            // pasada de la suite sin reseed).
            // (`refresh` antes de actualizar: el modelo en memoria está stale
            // y `update()` no marcaría nada como cambiado.)
            $milestone->refresh()->update(['name' => 'Primera evaluación']);
        }
    }

    public function test_evaluacion_safeexam()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('safe_exam.index'));
            $browser->assertRouteIs('safe_exam.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Safe Exam Browser'));
        });
    }

    // Registros

    public function test_registros()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('registros.index'));
            $browser->assertRouteIs('registros.index');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Records'));
        });
    }

    public function test_logs()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('logs'));
            $browser->assertRouteIs('logs');
            $browser->assertDontSee('Ignition');
            $browser->assertSee('Laravel Log Viewer');
        });
    }

    // General

    public function test_cursos()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('users.portada'));
            $browser->assertRouteIs('users.portada');
            $browser->assertDontSee('Ignition');
            $browser->assertSee(__('Courses'));
        });
    }

    public function test_logout()
    {
        $this->browse(function (Browser $browser) {
            $browser->logout();
            $browser->visit(route('portada'));
            $browser->assertRouteIs('portada');
            $browser->assertDontSee('Ignition');
        });
    }
}

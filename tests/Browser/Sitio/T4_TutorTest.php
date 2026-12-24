<?php

namespace Tests\Browser\Sitio;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserUiHelpers;
use Tests\DuskTestCase;

class T4_TutorTest extends DuskTestCase
{
    use BrowserUiHelpers;

    public function test_login()
    {
        $this->browse(function (Browser $browser) {
            $this->loginAs($browser, 'tutor@ikasgela.com', '12345Abcde', 'tutor.index');
        });
    }

    public function test_informe()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('tutor.index'));
            $browser->assertRouteIs('tutor.index');
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Group report'));
        });
    }

    public function test_actividades()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('tutor.tareas_enviadas'));
            $browser->assertRouteIs('tutor.tareas_enviadas');
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Activities per day'));
        });
    }

    public function test_informes_resultados()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('results.index'));
            $browser->assertRouteIs('results.index');
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Evaluation and calification'));
        });
    }

    public function test_informes_progreso()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('archivo.outline'));
            $browser->assertRouteIs('archivo.outline');
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Course progress'));
        });
    }

    public function test_informes_archivo()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('archivo.index'));
            $browser->assertRouteIs('archivo.index');
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Archived'));
        });
    }

    public function test_informes_diario()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('archivo.diario'));
            $browser->assertRouteIs('archivo.diario');
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Activity journal'));
        });
    }

    public function test_cursos()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('users.portada'));
            $browser->assertRouteIs('users.portada');
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Courses'));
        });
    }

    public function test_logout()
    {
        $this->browse(function (Browser $browser) {
            $this->logoutToPortada($browser);
        });
    }
}

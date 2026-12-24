<?php

namespace Tests\Browser\Sitio;

use App\Models\YoutubeVideo;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserUiHelpers;
use Tests\DuskTestCase;

/**
 * Phase 6: Admin resource management overview.
 * Tests basic admin CRUD for various resource types.
 */
class T11_AdminRecursosTest extends DuskTestCase
{
    use BrowserUiHelpers;

    private static ?int $youtubeVideoId = null;

    // --- Login ---

    public function test_login(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAs($browser, 'admin@ikasgela.com', '12345Abcde', 'admin.index');
        });
    }

    // --- YouTube Videos CRUD ---

    public function test_crear_youtube_video(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('youtube_videos.index'));
            $browser->visit(route('youtube_videos.create'));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('New YouTube video'));

            $browser->type('titulo', '__Dusk_YT_Video__');
            $browser->type('descripcion', 'Video de test Dusk');
            $browser->type('codigo', 'dQw4w9WgXcQ');
            $browser->press(__('Save'));

            // After store, should redirect to index
            $this->assertNoAppErrors($browser);
            $browser->assertSee('__Dusk_YT_Video__');

            self::$youtubeVideoId = YoutubeVideo::where('titulo', '__Dusk_YT_Video__')->value('id');
        });
    }

    public function test_editar_youtube_video(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('youtube_videos.index'));
            $browser->visit(route('youtube_videos.edit', self::$youtubeVideoId));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Edit YouTube video'));

            $browser->clear('titulo');
            $browser->type('titulo', '__Dusk_YT_Video_Editado__');
            $browser->press(__('Save'));

            $browser->assertRouteIs('youtube_videos.index');
            $this->assertNoAppErrors($browser);
            $browser->assertSee('__Dusk_YT_Video_Editado__');
        });
    }

    public function test_eliminar_youtube_video(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('youtube_videos.index'));
            $this->assertNoAppErrors($browser);

            $id = self::$youtubeVideoId;
            // Find and delete using form
            $browser->script(
                "document.querySelector(\"form[action='" . route('youtube_videos.destroy', $id) . "']\").querySelector('[name=borrar]').click();"
            );
            $browser->waitFor('div#single-click-confirm-modal');
            $browser->press(__('Confirm'));

            $browser->assertRouteIs('youtube_videos.index');
            $this->assertNoAppErrors($browser);
            $browser->assertDontSee('__Dusk_YT_Video_Editado__');
        });
    }

    // --- Navigate resources list ---

    public function test_recursos_markdown(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('markdown_texts.index'));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Resources: Markdown texts'));
        });
    }

    public function test_recursos_youtube(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('youtube_videos.index'));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Resources: YouTube videos'));
        });
    }

    public function test_recursos_ficheros(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('file_resources.index'));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Resources: Files'));
        });
    }

    public function test_recursos_enlaces(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('link_collections.index'));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Resources: Link collections'));
        });
    }

    public function test_recursos_cuestionarios(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('cuestionarios.index'));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Questionnaires'));
        });
    }

    public function test_recursos_imagenes(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('file_uploads.index'));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Resources: Image uploads'));
        });
    }

    public function test_recursos_rubricas(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('rubrics.index'));
            $this->assertNoAppErrors($browser);
            $browser->assertSee(__('Rubrics'));
        });
    }

    // --- Cleanup ---

    public function test_teardown(): void
    {
        if (self::$youtubeVideoId) {
            YoutubeVideo::find(self::$youtubeVideoId)?->delete();
        }
        $this->assertTrue(true);
    }

    // --- Logout ---

    public function test_logout(): void
    {
        $this->browse(function (Browser $browser) {
            $this->logoutToPortada($browser);
        });
    }
}

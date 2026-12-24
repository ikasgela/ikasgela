<?php

namespace Tests\Feature\Estructura;

use App\Models\Actividad;
use App\Models\Cuestionario;
use App\Models\Curso;
use App\Models\FileResource;
use App\Models\FileUpload;
use App\Models\FlashDeck;
use App\Models\IntellijProject;
use App\Models\LinkCollection;
use App\Models\MarkdownText;
use App\Models\Rubric;
use App\Models\Selector;
use App\Models\TestResult;
use App\Models\YoutubeVideo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class ActividadesExtraTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    // --- plantillas (route group + controller middleware: role:profesor|admin) ---

    public function test_plantillas()
    {
        // Auth - profesor o admin
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        setting_usuario(['curso_actual' => $actividad->unidad->curso_id]);

        // When
        $response = $this->get(route('actividades.plantillas'));

        // Then
        $response->assertSuccessful();
    }

    public function test_profesor_not_plantillas()
    {
        // Auth - not_admin (alumno+profesor+tutor) es profesor: puede
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        setting_usuario(['curso_actual' => $actividad->unidad->curso_id]);

        // When
        $response = $this->get(route('actividades.plantillas'));

        // Then
        $response->assertSuccessful();
    }

    public function test_not_auth_not_plantillas()
    {
        // When
        $response = $this->get(route('actividades.plantillas'));

        // Then
        $response->assertRedirect(route('login'));
    }

    // --- preview (exception in __construct: no role:admin, only role:alumno|profesor) ---

    public function test_preview()
    {
        // Auth - profesor can access preview (excluded from admin-only constraint)
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then
        $response->assertSuccessful();
    }

    public function test_alumno_not_plantilla_not_preview()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given - actividad that is NOT a plantilla and the alumno has no tarea
        $actividad = Actividad::factory()->create(['plantilla' => false]);

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then
        $response->assertNotFound();
    }

    public function test_alumno_with_tarea_preview()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given - actividad that is NOT a plantilla but the alumno has a tarea for it
        $actividad = Actividad::factory()->create(['plantilla' => false]);
        $this->alumno->actividades()->attach($actividad, ['estado' => 10]);

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then
        $response->assertSuccessful();
    }

    public function test_not_auth_not_preview()
    {
        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->get(route('actividades.preview', $actividad));

        // Then
        $response->assertRedirect(route('login'));
    }

    // --- reordenar (profesor|admin: route group + controller middleware) ---

    public function test_reordenar()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given - factory sets orden = id after creation, so update them explicitly
        $a1 = Actividad::factory()->create();
        $a2 = Actividad::factory()->create();
        $a1->update(['orden' => 1]);
        $a2->update(['orden' => 2]);

        // When
        $response = $this->post(route('actividades.reordenar', [$a1, $a2]));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividades', ['id' => $a1->id, 'orden' => 2]);
        $this->assertDatabaseHas('actividades', ['id' => $a2->id, 'orden' => 1]);
    }

    public function test_not_admin_not_reordenar()
    {
        // Auth - not_admin (alumno+profesor+tutor) es profesor: puede
        $this->actingAs($this->not_admin);

        // Given - la factory fija orden=id al crear; se sobreescribe a mano
        $a1 = Actividad::factory()->create();
        $a2 = Actividad::factory()->create();
        $a1->update(['orden' => 1]);
        $a2->update(['orden' => 2]);

        // When
        $response = $this->post(route('actividades.reordenar', [$a1, $a2]));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividades', ['id' => $a1->id, 'orden' => 2]);
        $this->assertDatabaseHas('actividades', ['id' => $a2->id, 'orden' => 1]);
    }

    // --- reordenar_recursos (profesor|admin: route group + controller middleware) ---

    public function test_reordenar_recursos()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given - create actividad with two youtube_video resources attached with pivot.orden
        $actividad = Actividad::factory()->create();
        $v1 = YoutubeVideo::factory()->create();
        $v2 = YoutubeVideo::factory()->create();
        $actividad->youtube_videos()->attach($v1, ['orden' => 1, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 12]);
        $actividad->youtube_videos()->attach($v2, ['orden' => 2, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 12]);

        // When
        $response = $this->post(route('actividades.reordenar_recursos', $actividad), [
            'a1' => 1,
            'a2' => 2,
        ]);

        // Then
        $response->assertRedirect();
        $actividad->refresh();
        $recursos = $actividad->recursos->keyBy('pivot.orden');
        $this->assertSame($v2->id, $recursos->get(1)->id);
        $this->assertSame($v1->id, $recursos->get(2)->id);
    }

    public function test_not_admin_not_reordenar_recursos()
    {
        // Auth - not_admin (alumno+profesor+tutor) es profesor: puede
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();
        $v1 = YoutubeVideo::factory()->create();
        $v2 = YoutubeVideo::factory()->create();
        $actividad->youtube_videos()->attach($v1, ['orden' => 1, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 12]);
        $actividad->youtube_videos()->attach($v2, ['orden' => 2, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 12]);

        // When
        $response = $this->post(route('actividades.reordenar_recursos', $actividad), [
            'a1' => 1,
            'a2' => 2,
        ]);

        // Then
        $response->assertRedirect();
    }

    public function test_reordenar_recursos_no_youtube_videos()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given - actividad con recursos que NO son vídeos (la causa del bug)
        $actividad = Actividad::factory()->create();
        $mt = MarkdownText::factory()->create();
        $rubric = Rubric::factory()->create();
        $actividad->markdown_texts()->attach($mt, ['orden' => 1, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 12]);
        $actividad->rubrics()->attach($rubric, ['orden' => 2, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 12]);

        // When - mover el segundo recurso hacia arriba
        $response = $this->post(route('actividades.reordenar_recursos', $actividad), [
            'a1' => 2,
            'a2' => 1,
        ]);

        // Then - el orden se intercambia y persiste en la base de datos
        $response->assertRedirect();
        $actividad->refresh();
        $recursos = $actividad->recursos->keyBy('pivot.orden');
        $this->assertSame($rubric->id, $recursos->get(1)->id);
        $this->assertSame($mt->id, $recursos->get(2)->id);
        $this->assertDatabaseHas('actividad_rubric', ['rubric_id' => $rubric->id, 'orden' => 1]);
        $this->assertDatabaseHas('actividad_markdown_text', ['markdown_text_id' => $mt->id, 'orden' => 2]);
    }

    // --- recurso_modificar_columnas (profesor|admin: route group + controller middleware) ---

    public function test_recurso_modificar_columnas_sumar()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create();
        $video = YoutubeVideo::factory()->create();
        $actividad->youtube_videos()->attach($video, ['orden' => 1, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 6]);

        // When
        $response = $this->post(route('actividades.recurso_modificar_columnas', $actividad), [
            'recurso' => 1,
            'accion' => 'sumar',
        ]);

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividad_youtube_video', ['youtube_video_id' => $video->id, 'columnas' => 7]);
    }

    public function test_recurso_modificar_columnas_restar()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create();
        $video = YoutubeVideo::factory()->create();
        $actividad->youtube_videos()->attach($video, ['orden' => 1, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 6]);

        // When
        $response = $this->post(route('actividades.recurso_modificar_columnas', $actividad), [
            'recurso' => 1,
            'accion' => 'restar',
        ]);

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividad_youtube_video', ['youtube_video_id' => $video->id, 'columnas' => 5]);
    }

    public function test_not_admin_not_recurso_modificar_columnas()
    {
        // Auth - not_admin (alumno+profesor+tutor) es profesor: puede
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();
        $video = YoutubeVideo::factory()->create();
        $actividad->youtube_videos()->attach($video, ['orden' => 1, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 6]);

        // When
        $response = $this->post(route('actividades.recurso_modificar_columnas', $actividad), [
            'recurso' => 1,
            'accion' => 'sumar',
        ]);

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividad_youtube_video', ['youtube_video_id' => $video->id, 'columnas' => 7]);
    }

    // --- revisar (role:profesor|admin) ---

    public function test_revisar()
    {
        // Auth - admin required due to controller __construct middleware
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create(['fecha_revision' => null]);

        // When
        $response = $this->post(route('actividades.revisar', $actividad));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseMissing('actividades', ['id' => $actividad->id, 'fecha_revision' => null]);
    }

    public function test_not_admin_not_revisar()
    {
        // Auth - not_admin (alumno+profesor+tutor) es profesor: puede
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('actividades.revisar', $actividad));

        // Then
        $response->assertRedirect();
    }

    public function test_not_auth_not_revisar()
    {
        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('actividades.revisar', $actividad));

        // Then
        $response->assertRedirect(route('login'));
    }

    // --- duplicar ---

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create();
        $count = Actividad::count();

        // When
        $response = $this->post(route('actividades.duplicar', $actividad));

        // Then
        $response->assertRedirect();
        $this->assertSame($count + 1, Actividad::count());
    }

    public function test_not_admin_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('actividades.duplicar', $actividad));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_duplicar()
    {
        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('actividades.duplicar', $actividad));

        // Then
        $response->assertRedirect(route('login'));
    }

    // --- duplicar_grupo (covers crear_duplicado, mover, mover_multiple private methods) ---

    public function test_duplicar_grupo()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $count = Actividad::count();

        // When
        $response = $this->post(route('actividades.duplicar_grupo'), [
            'seleccionadas' => [$actividad->id],
            'action' => 'duplicate',
        ]);

        // Then
        $response->assertRedirect();
        $this->assertSame($count + 1, Actividad::count());
    }

    public function test_duplicar_grupo_move()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $unidad_destino = $actividad->unidad;

        // When
        $response = $this->post(route('actividades.duplicar_grupo'), [
            'seleccionadas' => [$actividad->id],
            'action' => 'move',
            'unidad_id' => $unidad_destino->id,
        ]);

        // Then
        $response->assertRedirect();
    }

    public function test_not_admin_not_duplicar_grupo()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $actividad = Actividad::factory()->create();

        // When
        $response = $this->post(route('actividades.duplicar_grupo'), [
            'seleccionadas' => [$actividad->id],
            'action' => 'duplicate',
        ]);

        // Then
        $response->assertForbidden();
    }

    // --- export ---

    public function test_export()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given - set a curso_actual so the export can build its data
        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);

        // When
        $response = $this->get(route('actividades.export'));

        // Then
        $response->assertSuccessful();
    }

    public function test_not_admin_not_export()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // When
        $response = $this->get(route('actividades.export'));

        // Then
        $response->assertForbidden();
    }

    // --- ampliar_plazo_todas (requires role:profesor|tutor AND role:admin → use not_profesor = alumno+admin+tutor) ---

    public function test_ampliar_plazo_todas()
    {
        // Auth - needs admin (controller __construct) AND profesor|tutor (route group)
        // not_profesor = alumno+admin+tutor: has both admin and tutor
        $this->actingAs($this->not_profesor);

        // Given - empty curso (no alumnos, nothing to iterate)
        $curso = Curso::factory()->create(['silence_notifications' => true]);

        // When
        $response = $this->post(route('actividades.ampliar_todas', $curso));

        // Then
        $response->assertRedirect();
    }

    public function test_not_profesor_tutor_not_ampliar_plazo_todas()
    {
        // Auth - alumno has neither prof|tutor nor admin
        $this->actingAs($this->alumno);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('actividades.ampliar_todas', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_ampliar_plazo_todas()
    {
        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('actividades.ampliar_todas', $curso));

        // Then
        $response->assertRedirect(route('login'));
    }

    // --- duplicar_grupo with mm action (covers mover_multiple private method) ---

    public function test_duplicar_grupo_mover_multiple()
    {
        $this->actingAs($this->admin);

        // Create two actividades in same curso with explicit orden
        $a1 = Actividad::factory()->create(['plantilla' => true, 'orden' => 1]);
        $a2 = Actividad::factory()->create([
            'plantilla' => true,
            'orden' => 2,
            'unidad_id' => $a1->unidad_id,
        ]);

        // Set curso_actual to the curso of these actividades
        setting_usuario(['curso_actual' => $a1->unidad->curso_id]);

        // Use mm_{id} action to trigger mover_multiple (move a1 towards a2)
        $response = $this->post(route('actividades.duplicar_grupo'), [
            'seleccionadas' => [$a1->id],
            'action' => 'mm_' . $a2->id,
        ]);

        $response->assertRedirect();
    }

    public function test_duplicar_grupo_mover_multiple_subir()
    {
        $this->actingAs($this->admin);

        // Create two actividades in same curso with explicit orden (move a2 towards a1 = moving up)
        $a1 = Actividad::factory()->create(['plantilla' => true, 'orden' => 10]);
        $a2 = Actividad::factory()->create([
            'plantilla' => true,
            'orden' => 20,
            'unidad_id' => $a1->unidad_id,
        ]);

        setting_usuario(['curso_actual' => $a1->unidad->curso_id]);

        // Move a2 towards a1 (upward)
        $response = $this->post(route('actividades.duplicar_grupo'), [
            'seleccionadas' => [$a2->id],
            'action' => 'mm_' . $a1->id,
        ]);

        $response->assertRedirect();
    }

    public function test_duplicar_grupo_mover_multiple_con_unidad_filtro()
    {
        $this->actingAs($this->admin);

        $a1 = Actividad::factory()->create(['plantilla' => true, 'orden' => 1]);
        $a2 = Actividad::factory()->create([
            'plantilla' => true,
            'orden' => 2,
            'unidad_id' => $a1->unidad_id,
        ]);

        setting_usuario(['curso_actual' => $a1->unidad->curso_id]);

        // Set session to filter by unidad_id — covers line 636 in mover_multiple
        $this->withSession(['profesor_unidad_id_disponibles' => $a1->unidad_id]);

        $response = $this->post(route('actividades.duplicar_grupo'), [
            'seleccionadas' => [$a1->id],
            'action' => 'mm_' . $a2->id,
        ]);

        $response->assertRedirect();
    }

    // --- Actividad model method tests ---

    public function test_is_expired_con_auto_avance()
    {
        $actividad = Actividad::factory()->create(['auto_avance' => true]);

        $this->assertFalse($actividad->is_expired);
    }

    public function test_envio_permitido_con_intellij_project_sin_fork()
    {
        $actividad = Actividad::factory()->create();
        $project = IntellijProject::factory()->create();
        $actividad->intellij_projects()->attach($project, [
            'fork' => null,
            'orden' => 0,
            'titulo_visible' => true,
            'descripcion_visible' => true,
            'columnas' => 1,
        ]);

        $this->assertFalse($actividad->envioPermitido());
    }

    public function test_envio_permitido_con_cuestionario_sin_responder()
    {
        $actividad = Actividad::factory()->create();
        $cuestionario = Cuestionario::factory()->create(['respondido' => false]);
        $actividad->cuestionarios()->attach($cuestionario, [
            'orden' => 0,
            'titulo_visible' => true,
            'descripcion_visible' => true,
            'columnas' => 1,
        ]);

        $this->assertFalse($actividad->envioPermitido());
    }

    public function test_envio_permitido_con_file_upload_sin_archivos()
    {
        $actividad = Actividad::factory()->create();
        $file_upload = FileUpload::factory()->create();
        $actividad->file_uploads()->attach($file_upload, [
            'orden' => 0,
            'titulo_visible' => true,
            'descripcion_visible' => true,
            'columnas' => 1,
        ]);

        $this->assertFalse($actividad->envioPermitido());
    }

    private function pivotData(array $extra = []): array
    {
        return array_merge(['orden' => 0, 'titulo_visible' => true, 'descripcion_visible' => true, 'columnas' => 1], $extra);
    }

    public function test_duplicar_recursos_consumibles_con_aleatorios()
    {
        $actividad = Actividad::factory()->create();
        $project = IntellijProject::factory()->create();
        $actividad->intellij_projects()->attach($project, $this->pivotData(['incluir_siempre' => false]));

        $actividad->duplicar_recursos_consumibles();

        // Synced to one random aleatorio project
        $this->assertCount(1, $actividad->fresh()->intellij_projects);
    }

    public function test_duplicar_recursos_consumibles_con_cuestionario()
    {
        $actividad = Actividad::factory()->create();
        $cuestionario = Cuestionario::factory()->create();
        $actividad->cuestionarios()->attach($cuestionario, ['orden' => 0]);

        $actividad->duplicar_recursos_consumibles();

        // Original detached, copy attached
        $this->assertCount(1, $actividad->fresh()->cuestionarios);
        $this->assertNotEquals($cuestionario->id, $actividad->fresh()->cuestionarios->first()->id);
    }

    public function test_duplicar_recursos_consumibles_con_file_upload()
    {
        $actividad = Actividad::factory()->create();
        $file_upload = FileUpload::factory()->create();
        $actividad->file_uploads()->attach($file_upload, $this->pivotData());

        $actividad->duplicar_recursos_consumibles();

        $this->assertCount(1, $actividad->fresh()->file_uploads);
        $this->assertNotEquals($file_upload->id, $actividad->fresh()->file_uploads->first()->id);
    }

    public function test_duplicar_recursos_consumibles_con_rubric()
    {
        $actividad = Actividad::factory()->create();
        $rubric = Rubric::factory()->create();
        $actividad->rubrics()->attach($rubric, $this->pivotData());

        $actividad->duplicar_recursos_consumibles();

        $this->assertCount(1, $actividad->fresh()->rubrics);
        $this->assertNotEquals($rubric->id, $actividad->fresh()->rubrics->first()->id);
    }

    public function test_duplicar_recursos_consumibles_con_test_result()
    {
        $actividad = Actividad::factory()->create();
        $test_result = TestResult::factory()->create();
        $actividad->test_results()->attach($test_result, $this->pivotData());

        $actividad->duplicar_recursos_consumibles();

        $this->assertCount(1, $actividad->fresh()->test_results);
        $this->assertNotEquals($test_result->id, $actividad->fresh()->test_results->first()->id);
    }

    public function test_duplicar_recursos_con_curso_null()
    {
        $actividad = Actividad::factory()->create();
        $pivot = $this->pivotData();

        $file_resource = FileResource::factory()->create();
        $file_upload = FileUpload::factory()->create();
        $youtube_video = YoutubeVideo::factory()->create();
        $markdown_text = MarkdownText::factory()->create();
        $intellij_project = IntellijProject::factory()->create();
        $link_collection = LinkCollection::factory()->create();
        $cuestionario = Cuestionario::factory()->create();
        $rubric = Rubric::factory()->create();
        $test_result = TestResult::factory()->create();
        $selector = Selector::factory()->create();
        $flash_deck = FlashDeck::factory()->create();

        $actividad->file_resources()->attach($file_resource, $pivot);
        $actividad->file_uploads()->attach($file_upload, $pivot);
        $actividad->youtube_videos()->attach($youtube_video, $pivot);
        $actividad->markdown_texts()->attach($markdown_text, $pivot);
        $actividad->intellij_projects()->attach($intellij_project, $this->pivotData(['incluir_siempre' => false]));
        $actividad->link_collections()->attach($link_collection, $pivot);
        $actividad->cuestionarios()->attach($cuestionario, $pivot);
        $actividad->rubrics()->attach($rubric, $pivot);
        $actividad->test_results()->attach($test_result, $pivot);
        $actividad->selectors()->attach($selector, $pivot);
        $actividad->flash_decks()->attach($flash_deck, $pivot);

        $actividad->duplicar_recursos(null);

        $fresh = $actividad->fresh();
        $this->assertCount(1, $fresh->file_resources);
        $this->assertCount(1, $fresh->file_uploads);
        $this->assertCount(1, $fresh->youtube_videos);
        $this->assertCount(1, $fresh->markdown_texts);
        $this->assertCount(1, $fresh->intellij_projects);
        $this->assertCount(1, $fresh->link_collections);
        $this->assertCount(1, $fresh->cuestionarios);
        $this->assertCount(1, $fresh->rubrics);
        $this->assertCount(1, $fresh->test_results);
        $this->assertCount(1, $fresh->selectors);
        $this->assertCount(1, $fresh->flash_decks);
    }
}

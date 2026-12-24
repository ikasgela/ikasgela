<?php

namespace Tests\Feature\SafeExam;

use App\Http\Controllers\SafeExamController;
use App\Models\Actividad;
use App\Models\AllowedApp;
use App\Models\AllowedUrl;
use App\Models\Curso;
use App\Models\SafeExam;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Override;
use Tests\TestCase;

class SafeExamControllerTest extends TestCase
{
    use DatabaseTransactions;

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

        // When
        $response = $this->get(route('safe_exam.index'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Safe Exam Browser')]);
    }

    public function test_not_auth_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // When
        $response = $this->get(route('safe_exam.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_reset_token()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('safe_exam.reset_token', $curso));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('safe_exams', ['curso_id' => $curso->id]);
        $this->assertNotEmpty(SafeExam::where('curso_id', $curso->id)->first()->token);
    }

    public function test_not_auth_not_reset_token()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('safe_exam.reset_token', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_delete_token()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::factory()->create(['curso_id' => $curso->id]);
        $this->assertNotEmpty($safe_exam->token);

        // When
        $response = $this->delete(route('safe_exam.delete_token', $curso));

        // Then
        $response->assertRedirect();
        $safe_exam->refresh();
        $this->assertEmpty($safe_exam->token);
    }

    public function test_not_auth_not_delete_token()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->delete(route('safe_exam.delete_token', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_reset_quit_password()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('safe_exam.reset_quit_password', $curso));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('safe_exams', ['curso_id' => $curso->id]);
        $this->assertNotEmpty(SafeExam::where('curso_id', $curso->id)->first()->quit_password);
    }

    public function test_not_auth_not_reset_quit_password()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('safe_exam.reset_quit_password', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_delete_quit_password()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::factory()->create(['curso_id' => $curso->id]);
        $this->assertNotEmpty($safe_exam->quit_password);

        // When
        $response = $this->delete(route('safe_exam.delete_quit_password', $curso));

        // Then
        $response->assertRedirect();
        $safe_exam->refresh();
        $this->assertEmpty($safe_exam->quit_password);
    }

    public function test_not_auth_not_delete_quit_password()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->delete(route('safe_exam.delete_quit_password', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_allowed()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $safe_exam = SafeExam::factory()->create();

        // When
        $response = $this->get(route('safe_exam.allowed', $safe_exam));

        // Then
        $response->assertSuccessful();
    }

    public function test_not_auth_not_allowed()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $safe_exam = SafeExam::factory()->create();

        // When
        $response = $this->get(route('safe_exam.allowed', $safe_exam));

        // Then
        $response->assertForbidden();
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $safe_exam = SafeExam::factory()->create();

        // When
        $response = $this->get(route('safe_exam.configure', $safe_exam));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Configure options')]);
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $safe_exam = SafeExam::factory()->create();

        // When
        $response = $this->get(route('safe_exam.configure', $safe_exam));

        // Then
        $response->assertForbidden();
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $safe_exam = SafeExam::factory()->create(['full_screen' => false, 'show_toolbar' => false]);

        // When
        $response = $this->put(route('safe_exam.update', $safe_exam), [
            'full_screen' => 'on',
        ]);

        // Then
        $response->assertRedirect(route('safe_exam.index'));
        $this->assertDatabaseHas('safe_exams', ['id' => $safe_exam->id, 'full_screen' => true]);
    }

    public function test_not_auth_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $safe_exam = SafeExam::factory()->create();

        // When
        $response = $this->put(route('safe_exam.update', $safe_exam), []);

        // Then
        $response->assertForbidden();
    }

    public function test_exit_seb()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given a quit_password hash matching a real SafeExam
        SafeExam::factory()->create(['quit_password' => 'some_password']);
        $hash = hash('sha256', 'some_password');

        // When
        $response = $this->get(route('safe_exam.exit_seb', $hash));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Exiting Safe Exam Browser')]);
    }

    public function test_exit_seb_invalid_hash()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given a hash that does not match any SafeExam
        $hash = hash('sha256', 'no_existe');

        // When
        $response = $this->get(route('safe_exam.exit_seb', $hash));

        // Then
        $response->assertForbidden();
    }

    public function test_config_seb()
    {
        // config_seb is public (no auth), but needs a SafeExam
        $safe_exam = SafeExam::factory()->create([
            'full_screen' => true,
            'show_toolbar' => false,
        ]);
        $curso = $safe_exam->curso;

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertStringContainsString('<?xml', $response->streamedContent());
    }

    public function test_config_seb_with_allowed_apps()
    {
        $safe_exam = SafeExam::factory()->create([
            'full_screen' => false,
            'show_toolbar' => true,
        ]);
        $curso = $safe_exam->curso;
        AllowedApp::factory()->create(['safe_exam_id' => $safe_exam->id, 'disabled' => false]);
        AllowedUrl::factory()->create(['safe_exam_id' => $safe_exam->id, 'disabled' => false, 'url' => 'https://example.com/path']);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
    }

    public function test_config_seb_curso_with_no_safe_exam()
    {
        $curso = Curso::factory()->create();

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertNotFound();
    }

    public function test_get_domain()
    {
        $controller = new SafeExamController;
        $result = $controller->get_domain('www.example.com');
        $this->assertEquals('example.com', $result);
    }

    // --- config_seb con token en la URL: identidad opaca del alumno ---

    private function tokenPara(User $usuario, Curso $curso): string
    {
        $token = hash('sha256', random_bytes(32));
        Cache::put("seb_config_token:$token", [
            'user_id' => $usuario->id,
            'curso_id' => $curso->id,
        ], now()->addMinutes(15));

        return $token;
    }

    public function test_config_seb_con_token_incluye_urls_de_actividades_asignadas()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $plantilla = $this->plantillaConUrl($curso, 'https://plantilla.example.com/');
        $usuario = $this->alumnoConActividad($plantilla);

        $token = $this->tokenPara($usuario, $curso);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso->id]) . '?token=' . $token);

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringContainsString('https://plantilla.example.com/', $content);
    }

    public function test_config_seb_con_token_invalido_solo_urls_del_curso()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $plantilla = $this->plantillaConUrl($curso, 'https://plantilla.example.com/');
        $usuario = $this->alumnoConActividad($plantilla);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso->id]) . '?token=' . str_repeat('a', 64));

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringNotContainsString('https://plantilla.example.com/', $content);
    }

    public function test_config_seb_con_token_de_otro_curso_solo_urls_del_curso()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $otro_curso = Curso::factory()->create();
        $plantilla_otro = $this->plantillaConUrl($otro_curso, 'https://otro.example.com/');
        $usuario = $this->alumnoConActividad($plantilla_otro);

        // token creado para otro curso; se pide el de curso
        $token = $this->tokenPara($usuario, $otro_curso);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso->id]) . '?token=' . $token);

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringNotContainsString('https://otro.example.com/', $content);
    }

    // --- config_seb con la sesión activa: URLs de las actividades asignadas ---

    private function plantillaConUrl(Curso $curso, string $url): Actividad
    {
        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
            'tags' => 'seb',
        ]);
        $safe_exam_plantilla = SafeExam::create(['actividad_id' => $plantilla->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'url' => $url,
            'disabled' => false,
        ]);

        return $plantilla;
    }

    private function alumnoConActividad(Actividad $plantilla): User
    {
        $actividad = Actividad::factory()->create([
            'unidad_id' => $plantilla->unidad_id,
            'plantilla' => false,
            'plantilla_id' => $plantilla->id,
            'tags' => 'seb',
        ]);
        $usuario = User::factory()->create();
        $usuario->actividades()->attach($actividad, ['estado' => 20]);

        return $usuario;
    }

    public function test_config_seb_con_sesion_incluye_urls_de_actividades_asignadas()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $plantilla = $this->plantillaConUrl($curso, 'https://plantilla.example.com/');
        $usuario = $this->alumnoConActividad($plantilla);

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringContainsString('https://plantilla.example.com/', $content);
    }

    public function test_config_seb_sin_sesion_solo_urls_del_curso()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $plantilla = $this->plantillaConUrl($curso, 'https://plantilla.example.com/');
        $this->alumnoConActividad($plantilla);

        // sin sesión → solo URLs del curso (comportamiento por defecto del SEB)
        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringNotContainsString('https://plantilla.example.com/', $content);
    }

    public function test_config_seb_con_sesion_no_incluye_plantillas_de_otros_cursos()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);

        $otro_curso = Curso::factory()->create();
        $plantilla_otro = $this->plantillaConUrl($otro_curso, 'https://otro.example.com/');
        $usuario = $this->alumnoConActividad($plantilla_otro);

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertStringNotContainsString('https://otro.example.com/', $response->streamedContent());
    }

    public function test_config_seb_con_sesion_incluye_urls_propia_de_actividad()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);

        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $actividad = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => false,
            'tags' => 'seb',
        ]);
        $safe_exam_actividad = SafeExam::create(['actividad_id' => $actividad->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_actividad->id,
            'url' => 'https://propia.example.com/',
            'disabled' => false,
        ]);

        $usuario = User::factory()->create();
        $usuario->actividades()->attach($actividad, ['estado' => 20]);

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertStringContainsString('https://propia.example.com/', $response->streamedContent());
    }

    public function test_config_seb_con_sesion_incluye_apps_de_actividad()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);

        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
            'tags' => 'seb',
        ]);
        $safe_exam_plantilla = SafeExam::create(['actividad_id' => $plantilla->id]);
        AllowedApp::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'title' => 'AppPlantilla',
            'executable' => 'app.exe',
            'disabled' => false,
        ]);
        $usuario = $this->alumnoConActividad($plantilla);

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertStringContainsString('AppPlantilla', $response->streamedContent());
    }

    public function test_config_seb_con_sesion_omite_actividades_no_seb()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);

        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $actividad = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => false,
            'tags' => 'examen', // sin etiqueta seb
        ]);
        $safe_exam_actividad = SafeExam::create(['actividad_id' => $actividad->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_actividad->id,
            'url' => 'https://no-seb.example.com/',
            'disabled' => false,
        ]);

        $usuario = User::factory()->create();
        $usuario->actividades()->attach($actividad, ['estado' => 20]);

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertStringNotContainsString('https://no-seb.example.com/', $response->streamedContent());
    }

    public function test_config_seb_con_sesion_omite_actividades_enviadas()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);

        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $actividad = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => false,
            'tags' => 'seb',
        ]);
        $safe_exam_actividad = SafeExam::create(['actividad_id' => $actividad->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_actividad->id,
            'url' => 'https://enviada.example.com/',
            'disabled' => false,
        ]);

        $usuario = User::factory()->create();
        $usuario->actividades()->attach($actividad, ['estado' => 30]); // ya enviada

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertStringNotContainsString('https://enviada.example.com/', $response->streamedContent());
    }

    public function test_config_seb_con_sesion_omite_urls_deshabilitadas()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);

        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
            'tags' => 'seb',
        ]);
        $safe_exam_plantilla = SafeExam::create(['actividad_id' => $plantilla->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'url' => 'https://deshabilitada.example.com/',
            'disabled' => true,
        ]);
        $usuario = $this->alumnoConActividad($plantilla);

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertStringNotContainsString('https://deshabilitada.example.com/', $response->streamedContent());
    }

    public function test_config_seb_no_duplica_urls_de_curso_y_actividad()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);

        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
            'tags' => 'seb',
        ]);
        $safe_exam_plantilla = SafeExam::create(['actividad_id' => $plantilla->id]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $usuario = $this->alumnoConActividad($plantilla);

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertSame(1, substr_count($response->streamedContent(), 'https://curso.example.com/'), 'la URL del curso debe aparecer solo una vez');
    }

    public function test_index_download_config_apunta_al_curso()
    {
        $this->actingAs($this->admin);
        $curso = Curso::factory()->create();

        $response = $this->get(route('safe_exam.index'));

        $response->assertSuccessful();
        $response->assertSee('href="' . route('safe_exam.config_seb', [$curso->id]) . '"', false);
    }

    public function test_config_seb_curso_disabled_y_actividad_habilitada_misma_clave()
    {
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::create(['curso_id' => $curso->id]);
        AllowedApp::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'title' => 'AppCompartida',
            'executable' => 'app.exe',
            'disabled' => true,
        ]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://misma.example.com/',
            'disabled' => true,
        ]);

        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
            'tags' => 'seb',
        ]);
        $safe_exam_plantilla = SafeExam::create(['actividad_id' => $plantilla->id]);
        AllowedApp::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'title' => 'AppCompartida',
            'executable' => 'app.exe',
            'disabled' => false,
        ]);
        AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'url' => 'https://misma.example.com/',
            'disabled' => false,
        ]);

        $usuario = $this->alumnoConActividad($plantilla);

        $this->actingAs($usuario);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('AppCompartida', $content);
        $this->assertStringContainsString('https://misma.example.com/', $content);
    }

    public function test_template_safe_exam_not_configure()
    {
        $this->actingAs($this->admin);
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $safe_exam = SafeExam::create(['actividad_id' => $actividad->id]);

        $response = $this->get(route('safe_exam.configure', $safe_exam));

        $response->assertNotFound();
    }

    public function test_template_safe_exam_not_update()
    {
        $this->actingAs($this->admin);
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $safe_exam = SafeExam::create(['actividad_id' => $actividad->id]);

        $response = $this->put(route('safe_exam.update', $safe_exam), [
            'full_screen' => 'on',
        ]);

        $response->assertNotFound();
    }
}

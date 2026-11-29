<?php

namespace Tests\Feature\SafeExam;

use Override;
use App\Models\Curso;
use App\Models\SafeExam;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SafeExamControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    public function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function testIndex()
    {
        // Auth
        $this->actingAs($this->admin);

        // When
        $response = $this->get(route('safe_exam.index'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Safe Exam Browser')]);
    }

    public function testNotAuthNotIndex()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // When
        $response = $this->get(route('safe_exam.index'));

        // Then
        $response->assertForbidden();
    }

    public function testResetToken()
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

    public function testNotAuthNotResetToken()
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

    public function testDeleteToken()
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

    public function testNotAuthNotDeleteToken()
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

    public function testResetQuitPassword()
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

    public function testNotAuthNotResetQuitPassword()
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

    public function testDeleteQuitPassword()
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

    public function testNotAuthNotDeleteQuitPassword()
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

    public function testAllowed()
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

    public function testNotAuthNotAllowed()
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

    public function testEdit()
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

    public function testNotAuthNotEdit()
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

    public function testUpdate()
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

    public function testNotAuthNotUpdate()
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

    public function testExitSeb()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given a quit_password hash (no admin needed)
        $hash = hash('sha256', 'some_password');

        // When
        $response = $this->get(route('safe_exam.exit_seb', $hash));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Exiting Safe Exam Browser')]);
    }

    public function testConfigSeb()
    {
        // config_seb is public (no auth), but needs a SafeExam
        $safe_exam = \App\Models\SafeExam::factory()->create([
            'full_screen' => true,
            'show_toolbar' => false,
        ]);
        $curso = $safe_exam->curso;

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $this->assertStringContainsString('<?xml', $response->streamedContent());
    }

    public function testConfigSebWithAllowedApps()
    {
        $safe_exam = \App\Models\SafeExam::factory()->create([
            'full_screen' => false,
            'show_toolbar' => true,
        ]);
        $curso = $safe_exam->curso;
        \App\Models\AllowedApp::factory()->create(['safe_exam_id' => $safe_exam->id, 'disabled' => false]);
        \App\Models\AllowedUrl::factory()->create(['safe_exam_id' => $safe_exam->id, 'disabled' => false, 'url' => 'https://example.com/path']);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
    }

    public function testConfigSebCursoWithNoSafeExam()
    {
        $curso = \App\Models\Curso::factory()->create();

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertNotFound();
    }

    public function testGetDomain()
    {
        $controller = new \App\Http\Controllers\SafeExamController();
        $result = $controller->get_domain('www.example.com');
        $this->assertEquals('example.com', $result);
    }

    // --- config_seb con user_id: URLs de las actividades asignadas al alumno ---

    private function plantillaConUrl(\App\Models\Curso $curso, string $url): \App\Models\Actividad
    {
        $unidad = \App\Models\Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = \App\Models\Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
        ]);
        $safe_exam_plantilla = \App\Models\SafeExam::create(['actividad_id' => $plantilla->id]);
        \App\Models\AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'url' => $url,
            'disabled' => false,
        ]);

        return $plantilla;
    }

    private function alumnoConActividad(\App\Models\Actividad $plantilla): \App\Models\User
    {
        $actividad = \App\Models\Actividad::factory()->create([
            'unidad_id' => $plantilla->unidad_id,
            'plantilla' => false,
            'plantilla_id' => $plantilla->id,
        ]);
        $usuario = \App\Models\User::factory()->create();
        $usuario->actividades()->attach($actividad);

        return $usuario;
    }

    public function testConfigSebConUserIdIncluyeUrlsDeActividadesAsignadas()
    {
        $curso = \App\Models\Curso::factory()->create();
        $safe_exam = \App\Models\SafeExam::create(['curso_id' => $curso->id]);
        \App\Models\AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $plantilla = $this->plantillaConUrl($curso, 'https://plantilla.example.com/');
        $usuario = $this->alumnoConActividad($plantilla);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso, 'user_id' => $usuario->id]));

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringContainsString('https://plantilla.example.com/', $content);
    }

    public function testConfigSebSinUserIdSoloUrlsDelCurso()
    {
        $curso = \App\Models\Curso::factory()->create();
        $safe_exam = \App\Models\SafeExam::create(['curso_id' => $curso->id]);
        \App\Models\AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $plantilla = $this->plantillaConUrl($curso, 'https://plantilla.example.com/');
        $usuario = $this->alumnoConActividad($plantilla);

        $response = $this->get(route('safe_exam.config_seb', $curso));

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringNotContainsString('https://plantilla.example.com/', $content);
    }

    public function testConfigSebConUserIdInexistenteSoloUrlsDelCurso()
    {
        $curso = \App\Models\Curso::factory()->create();
        $safe_exam = \App\Models\SafeExam::create(['curso_id' => $curso->id]);
        \App\Models\AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $plantilla = $this->plantillaConUrl($curso, 'https://plantilla.example.com/');
        $usuario = $this->alumnoConActividad($plantilla);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso, 'user_id' => 999999]));

        $response->assertSuccessful();
        $content = $response->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringNotContainsString('https://plantilla.example.com/', $content);
    }

    public function testConfigSebConUserIdNoIncluyePlantillasDeOtrosCursos()
    {
        $curso = \App\Models\Curso::factory()->create();
        $safe_exam = \App\Models\SafeExam::create(['curso_id' => $curso->id]);

        $otro_curso = \App\Models\Curso::factory()->create();
        $plantilla_otro = $this->plantillaConUrl($otro_curso, 'https://otro.example.com/');
        $usuario = $this->alumnoConActividad($plantilla_otro);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso, 'user_id' => $usuario->id]));

        $response->assertSuccessful();
        $this->assertStringNotContainsString('https://otro.example.com/', $response->streamedContent());
    }

    public function testConfigSebConUserIdIncluyeUrlsPropiaDeActividad()
    {
        $curso = \App\Models\Curso::factory()->create();
        $safe_exam = \App\Models\SafeExam::create(['curso_id' => $curso->id]);

        $unidad = \App\Models\Unidad::factory()->create(['curso_id' => $curso->id]);
        $actividad = \App\Models\Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => false,
        ]);
        $safe_exam_actividad = \App\Models\SafeExam::create(['actividad_id' => $actividad->id]);
        \App\Models\AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_actividad->id,
            'url' => 'https://propia.example.com/',
            'disabled' => false,
        ]);

        $usuario = \App\Models\User::factory()->create();
        $usuario->actividades()->attach($actividad);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso, 'user_id' => $usuario->id]));

        $response->assertSuccessful();
        $this->assertStringContainsString('https://propia.example.com/', $response->streamedContent());
    }

    public function testConfigSebConUserIdOmiteUrlsDeshabilitadas()
    {
        $curso = \App\Models\Curso::factory()->create();
        $safe_exam = \App\Models\SafeExam::create(['curso_id' => $curso->id]);

        $unidad = \App\Models\Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = \App\Models\Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
        ]);
        $safe_exam_plantilla = \App\Models\SafeExam::create(['actividad_id' => $plantilla->id]);
        \App\Models\AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'url' => 'https://deshabilitada.example.com/',
            'disabled' => true,
        ]);
        $usuario = $this->alumnoConActividad($plantilla);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso, 'user_id' => $usuario->id]));

        $response->assertSuccessful();
        $this->assertStringNotContainsString('https://deshabilitada.example.com/', $response->streamedContent());
    }

    public function testConfigSebNoIncluyeAppsDePlantillas()
    {
        $curso = \App\Models\Curso::factory()->create();
        $safe_exam = \App\Models\SafeExam::create(['curso_id' => $curso->id]);

        $unidad = \App\Models\Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = \App\Models\Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
        ]);
        $safe_exam_plantilla = \App\Models\SafeExam::create(['actividad_id' => $plantilla->id]);
        \App\Models\AllowedApp::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'title' => 'AppPlantilla',
            'executable' => 'app.exe',
            'disabled' => false,
        ]);
        $usuario = $this->alumnoConActividad($plantilla);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso, 'user_id' => $usuario->id]));

        $response->assertSuccessful();
        $this->assertStringNotContainsString('AppPlantilla', $response->streamedContent());
    }

    public function testConfigSebNoDuplicaUrlsDeCursoYActividad()
    {
        $curso = \App\Models\Curso::factory()->create();
        $safe_exam = \App\Models\SafeExam::create(['curso_id' => $curso->id]);
        \App\Models\AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);

        $unidad = \App\Models\Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = \App\Models\Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => true,
        ]);
        $safe_exam_plantilla = \App\Models\SafeExam::create(['actividad_id' => $plantilla->id]);
        \App\Models\AllowedUrl::factory()->create([
            'safe_exam_id' => $safe_exam_plantilla->id,
            'url' => 'https://curso.example.com/',
            'disabled' => false,
        ]);
        $usuario = $this->alumnoConActividad($plantilla);

        $response = $this->get(route('safe_exam.config_seb', ['curso' => $curso, 'user_id' => $usuario->id]));

        $response->assertSuccessful();
        $this->assertSame(1, substr_count($response->streamedContent(), 'https://curso.example.com/'), 'la URL del curso debe aparecer solo una vez');
    }
}

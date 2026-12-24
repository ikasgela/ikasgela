<?php

namespace Tests\Feature\Alumno;

use App\Models\Actividad;
use App\Models\AllowedUrl;
use App\Models\Curso;
use App\Models\Organization;
use App\Models\Period;
use App\Models\SafeExam;
use App\Models\Unidad;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Override;
use Tests\TestCase;

class AlumnoControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_portada()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $organization = Organization::factory()->create(['slug' => 'ikasgela']);
        Period::factory()->create(['organization_id' => $organization->id]);

        // When
        $response = $this->get(route('users.portada'));

        // Then
        $response->assertSuccessful();
    }

    public function test_portada_filtro()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $organization = Organization::factory()->create(['slug' => 'ikasgela']);
        Period::factory()->create(['organization_id' => $organization->id]);

        // When
        $response = $this->post(route('users.portada.filtro'), [
            'filtro_cursos_no_disponibles' => 'S',
        ]);

        // Then
        $response->assertSuccessful();
    }

    public function test_not_auth_not_portada()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('users.portada'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_tareas_banner_se_b_no_incluye_user_id()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $curso = Curso::factory()->create();
        $this->alumno->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id]);

        $safe_exam = SafeExam::factory()->create(['curso_id' => $curso->id]);

        $actividad = Actividad::factory()->create([
            'plantilla' => false,
            'tags' => 'seb',
            'unidad_id' => Unidad::factory()->create(['curso_id' => $curso->id])->id,
        ]);
        $this->alumno->actividades()->attach($actividad);

        // When
        $response = $this->get(route('users.home'));

        // Then — el banner seb no contiene el id de usuario, sino un token opaco
        $response->assertSuccessful();
        $response->assertSee('Open Safe Exam Browser');
        $response->assertDontSee('user_id=' . $this->alumno->id);
        $response->assertDontSee('?' . $this->alumno->id);

        // And — el banner incluye un token opaco cuyo contenido se valida en config_seb
        $href = $response->baseResponse->getContent();
        preg_match("/sebs?:\/\/[^\s\"']+?config_seb\?token=([a-f0-9]{64})/", $href, $matches);
        $this->assertNotEmpty($matches, 'el banner seb debería incluir un token de 64 hex');

        $entry = Cache::get('seb_config_token:' . $matches[1]);
        $this->assertSame($this->alumno->id, $entry['user_id']);
        $this->assertSame($curso->id, $entry['curso_id']);
    }

    public function test_banner_descarga_config_impersonated()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();
        $safe_exam = SafeExam::factory()->create(['curso_id' => $curso->id]);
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
            'url' => 'https://plantilla.example.com/',
            'disabled' => false,
        ]);

        $actividad = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla' => false,
            'plantilla_id' => $plantilla->id,
            'tags' => 'seb',
        ]);
        $this->alumno->cursos()->syncWithoutDetaching($curso);
        $this->alumno->actividades()->attach($actividad, ['estado' => 20]);
        setting_usuario(['curso_actual' => $curso->id], $this->alumno);

        // When
        $this->get(route('impersonate', [$this->alumno->id]));
        $response = $this->get(route('users.home'));

        // Then — el botón de descarga apunta a la ruta correcta del curso (no a safe_exam/{safe_exam_id})
        $response->assertSuccessful();
        $response->assertSee('Download SEB configuration file');
        $response->assertDontSee('safe_exam/' . $safe_exam_plantilla->id . '/config_seb');
        $response->assertSee(route('safe_exam.config_seb', [$curso->id]));

        // And — la descarga con la sesión impersonada incluye las URLs de las actividades
        $download = $this->get(route('safe_exam.config_seb', [$curso->id]));
        $download->assertSuccessful();
        $content = $download->streamedContent();
        $this->assertStringContainsString('https://curso.example.com/', $content);
        $this->assertStringContainsString('https://plantilla.example.com/', $content);
    }

    public function test_tareas()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        // When
        $response = $this->get(route('users.home'));

        // Then
        $response->assertSuccessful();
    }

    public function test_not_alumno_not_tareas()
    {
        // Auth
        $this->actingAs($this->not_alumno_profesor);

        // Given
        // When
        $response = $this->get(route('users.home'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_tareas()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('users.home'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_portada_unauthenticated()
    {
        // When
        $response = $this->get(route('users.portada'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_portada_as_profesor()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $organization = Organization::factory()->create(['slug' => 'ikasgela']);
        Period::factory()->create(['organization_id' => $organization->id]);

        // When - portada doesn't have authorization, allows any auth user
        $response = $this->get(route('users.portada'));

        // Then
        $response->assertSuccessful();
    }

    public function test_portada_filtro_unauthenticated()
    {
        // When
        $response = $this->post(route('users.portada.filtro'), [
            'filtro_cursos_no_disponibles' => 'S',
        ]);

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_portada_filtro_as_profesor()
    {
        $this->actingAs($this->profesor);

        $organization = Organization::factory()->create(['slug' => 'ikasgela']);
        Period::factory()->create(['organization_id' => $organization->id]);

        $response = $this->post(route('users.portada.filtro'), [
            'filtro_cursos_no_disponibles' => 'S',
        ]);

        // portada.filtro doesn't have authorization, allows any auth user
        $response->assertSuccessful();
    }

    public function test_tareas_as_profesor()
    {
        $this->actingAs($this->profesor);

        $response = $this->get(route('users.home'));

        $response->assertForbidden();
    }

    public function test_tareas_as_tutor()
    {
        $this->actingAs($this->tutor);

        $response = $this->get(route('users.home'));

        $response->assertForbidden();
    }

    public function test_tareas_con_curso_actual()
    {
        $this->actingAs($this->alumno);

        $curso = Curso::factory()->create();
        setting_usuario(['curso_actual' => $curso->id]);

        $response = $this->get(route('users.home'));

        $response->assertSuccessful();
    }

    public function test_portada_filtro_toggle_off()
    {
        $this->actingAs($this->alumno);

        $organization = Organization::factory()->create(['slug' => 'ikasgela']);
        Period::factory()->create(['organization_id' => $organization->id]);

        // Filtro ya activado en sesión
        session(['users_filtro_cursos_no_disponibles' => 'S']);

        // Al volver a enviar, hace toggle-off
        $response = $this->post(route('users.portada.filtro'), [
            'filtro_cursos_no_disponibles' => 'S',
        ]);

        $response->assertSuccessful();
    }
}

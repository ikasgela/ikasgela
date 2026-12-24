<?php

namespace Tests\Feature\Estructura;

use App\Http\Controllers\CursoController;
use App\Jobs\ImportCurso;
use App\Models\Category;
use App\Models\Curso;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Tests\TestCase;

class CursosExtraTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_matricular()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $curso = Curso::factory()->create();
        $user = $this->alumno;

        // When
        $this->post(route('cursos.matricular', [$curso, $user]));

        // Then
        $this->assertDatabaseHas('curso_user', ['curso_id' => $curso->id, 'user_id' => $user->id]);
    }

    public function test_not_alumno_profesor_tutor_not_matricular()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();
        $user = $this->alumno;

        // When
        $response = $this->post(route('cursos.matricular', [$curso, $user]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_matricular()
    {
        // Auth
        // Given
        $curso = Curso::factory()->create();
        $user = $this->alumno;

        // When
        $response = $this->post(route('cursos.matricular', [$curso, $user]));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_curso_actual()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $curso = Curso::factory()->create();
        $user = $this->alumno;

        // When
        $response = $this->post(route('cursos.curso_actual', [$curso, $user]));

        // Then
        $response->assertRedirect();
    }

    public function test_not_alumno_profesor_tutor_not_curso_actual()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();
        $user = $this->alumno;

        // When
        $response = $this->post(route('cursos.curso_actual', [$curso, $user]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_curso_actual()
    {
        // Auth
        // Given
        $curso = Curso::factory()->create();
        $user = $this->alumno;

        // When
        $response = $this->post(route('cursos.curso_actual', [$curso, $user]));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_reset()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->delete(route('cursos.reset', $curso));

        // Then
        $response->assertRedirect();
    }

    public function test_not_admin_not_reset()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->delete(route('cursos.reset', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_reset()
    {
        // Auth
        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->delete(route('cursos.reset', $curso));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_limpiar_cache()
    {
        // Auth
        $this->actingAs($this->not_profesor);  // alumno+admin+tutor: passes role:admin (controller) and role:profesor|tutor (route)

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('cursos.limpiar_cache', $curso));

        // Then
        $response->assertRedirect();
    }

    public function test_not_profesor_tutor_not_limpiar_cache()
    {
        // Auth
        $this->actingAs($this->not_profesor_tutor);  // admin+alumno: passes role:admin but fails role:profesor|tutor

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('cursos.limpiar_cache', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_limpiar_cache()
    {
        // Auth
        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('cursos.limpiar_cache', $curso));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_toggle_matricula_abierta()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $curso = Curso::factory()->create(['matricula_abierta' => false]);

        // When
        $response = $this->post(route('cursos.toggle.matricula_abierta', $curso));

        // Then
        $response->assertRedirect();
        $curso->refresh();
        $this->assertTrue((bool) $curso->matricula_abierta);
    }

    public function test_not_admin_not_toggle_matricula_abierta()
    {
        // Auth
        $this->actingAs($this->not_admin);

        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('cursos.toggle.matricula_abierta', $curso));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_toggle_matricula_abierta()
    {
        // Given
        $curso = Curso::factory()->create();

        // When
        $response = $this->post(route('cursos.toggle.matricula_abierta', $curso));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_export()
    {
        $this->actingAs($this->admin);

        // Create a curso with no resources (to avoid Gitea/S3 calls)
        $curso = Curso::factory()->create();

        $response = $this->post(route('cursos.export', $curso));

        // Should stream a zip file download
        $response->assertSuccessful();
    }

    public function test_not_admin_not_export()
    {
        $this->actingAs($this->not_admin);
        $curso = Curso::factory()->create();

        $response = $this->post(route('cursos.export', $curso));
        $response->assertForbidden();
    }

    public function test_zip_directory_with_subdirs()
    {
        // Test the zipDirectoryWithSubdirs method directly
        $controller = new CursoController;

        $directorio = '/' . Str::uuid() . '/';
        Storage::disk('temp')->makeDirectory($directorio);
        Storage::disk('temp')->put($directorio . '/test.json', '{"test":1}');

        $zipName = Str::uuid() . '.zip';
        $result = $controller->zipDirectoryWithSubdirs($zipName, $directorio);

        $this->assertNotNull($result);

        // Cleanup
        Storage::disk('temp')->deleteDirectory($directorio);
    }

    public function test_import()
    {
        $this->actingAs($this->admin);

        Queue::fake();

        $category = Category::factory()->create();

        // Create a minimal valid ZIP file
        $zipPath = sys_get_temp_dir() . '/test-import.zip';
        $zip = new \ZipArchive;
        $zip->open($zipPath, \ZipArchive::CREATE);
        $zip->addFromString('curso.json', json_encode(['name' => 'Test']));
        $zip->close();

        $file = new UploadedFile($zipPath, 'test-import.zip', 'application/zip', null, true);

        $response = $this->post(route('cursos.import'), [
            'file' => $file,
            'category_id' => $category->id,
        ]);

        $response->assertRedirect(route('cursos.index'));
        Queue::assertPushed(ImportCurso::class);

        @unlink($zipPath);
    }
}

<?php

namespace Tests\Feature\Recursos\FileUploads;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\File;
use App\Models\FileUpload;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\TestCase;

class FileUploadsExtraTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_toggle_titulo_visible()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $curso = Curso::factory()->create();
        $file_upload = FileUpload::factory()->create(['curso_id' => $curso->id]);
        $actividad->file_uploads()->attach($file_upload);

        $this->assertDatabaseHas('actividad_file_upload', [
            'file_upload_id' => $file_upload->id,
            'titulo_visible' => true,
        ]);

        // When
        $response = $this->post(route('file_uploads.toggle.titulo_visible', [$actividad, $file_upload]));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividad_file_upload', [
            'file_upload_id' => $file_upload->id,
            'titulo_visible' => false,
        ]);
    }

    public function test_toggle_descripcion_visible()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $curso = Curso::factory()->create();
        $file_upload = FileUpload::factory()->create(['curso_id' => $curso->id]);
        $actividad->file_uploads()->attach($file_upload);

        $this->assertDatabaseHas('actividad_file_upload', [
            'file_upload_id' => $file_upload->id,
            'descripcion_visible' => true,
        ]);

        // When
        $response = $this->post(route('file_uploads.toggle.descripcion_visible', [$actividad, $file_upload]));

        // Then
        $response->assertRedirect();
        $this->assertDatabaseHas('actividad_file_upload', [
            'file_upload_id' => $file_upload->id,
            'descripcion_visible' => false,
        ]);
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $file_upload = FileUpload::factory()->create();
        $count = FileUpload::count();

        // When
        $response = $this->post(route('file_uploads.duplicar', $file_upload));

        // Then
        $response->assertRedirect(route('file_uploads.index'));
        $this->assertSame($count + 1, FileUpload::count());
    }

    public function test_not_auth_not_toggle()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $actividad = Actividad::factory()->create();
        $file_upload = FileUpload::factory()->create();

        // When
        $response = $this->post(route('file_uploads.toggle.titulo_visible', [$actividad, $file_upload]));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $file_upload = FileUpload::factory()->create();

        // When
        $response = $this->post(route('file_uploads.duplicar', $file_upload));

        // Then
        $response->assertForbidden();
    }

    public function test_duplicar_con_curso_destino()
    {
        $curso_destino = Curso::factory()->create();
        $file_upload = FileUpload::factory()->create();

        $clon = $file_upload->duplicar($curso_destino);

        $this->assertEquals($curso_destino->id, $clon->curso_id);
    }

    public function test_delete_with_files_elimina()
    {
        Storage::fake('s3');

        $file_upload = FileUpload::factory()->create();
        File::factory()->create([
            'uploadable_id' => $file_upload->id,
            'uploadable_type' => FileUpload::class,
            'path' => 'test.pdf',
        ]);

        $fileUploadId = $file_upload->id;

        $file_upload->delete_with_files();

        $this->assertNull(FileUpload::find($fileUploadId));
    }
}

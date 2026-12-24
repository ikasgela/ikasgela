<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\TestCase;

class TinymceUploadControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_get_s3_redirects_to_temporary_url()
    {
        Storage::fake('s3-urls');

        $this->actingAs($this->profesor);

        $response = $this->get(route('tinymce.upload.url') . '?path=images/test/file.jpg');

        // Should redirect (temporaryUrl returns a URL, and response redirects to it)
        $response->assertRedirect();
    }

    public function test_get_s3_invalid_path_aborts()
    {
        $this->actingAs($this->profesor);

        $response = $this->get(route('tinymce.upload.url') . '?path=../etc/passwd');

        $response->assertNotFound();
    }

    public function test_get_s3_no_path_aborts()
    {
        $this->actingAs($this->profesor);

        $response = $this->get(route('tinymce.upload.url'));

        $response->assertNotFound();
    }

    public function test_get_s3_non_images_path_aborts()
    {
        $this->actingAs($this->profesor);

        // Paths outside images/ should be rejected
        $response = $this->get(route('tinymce.upload.url') . '?path=documents/test/file.pdf');

        $response->assertNotFound();
    }

    public function test_get_s3_images_path_redirects()
    {
        Storage::fake('s3-urls');

        $this->actingAs($this->profesor);

        // Paths starting with images/ should work
        $response = $this->get(route('tinymce.upload.url') . '?path=images/uuid/file.jpg');

        $response->assertRedirect();
    }

    public function test_upload_image_stores_file_and_registers_database_record()
    {
        Storage::fake('s3');
        $this->actingAs($this->profesor);

        $response = $this->post(route('tinymce.upload.image'), [
            'image' => UploadedFile::fake()->image('tiny.png', 50, 50),
            'description' => 'Tiny image',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('path=images%2F', $response->getContent());
        $this->assertCount(1, Storage::disk('s3')->allFiles('images'));
        $this->assertDatabaseHas('files', [
            'user_id' => $this->profesor->id,
            'title' => 'tiny.png',
            'description' => 'Tiny image',
        ]);
    }
}

<?php

namespace Tests\Feature\Recursos\YoutubeVideos;

use App\Models\YoutubeVideo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class YoutubeVideosCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'titulo', 'codigo',
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_index()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->get(route('youtube_videos.index'));

        // Then
        $response->assertSuccessful()->assertSee($youtube_video->titulo);
    }

    public function test_index_admin_filtro()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->post(route('youtube_videos.index.filtro', ['curso_id' => $youtube_video->curso_id]));

        // Then
        $response->assertSuccessful()->assertSee($youtube_video->titulo);
    }

    public function test_not_admin_profesor_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('youtube_videos.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('youtube_videos.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        // When
        $response = $this->get(route('youtube_videos.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New YouTube video'), __('Save')]);
    }

    public function test_not_admin_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('youtube_videos.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('youtube_videos.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->make();
        $total = YoutubeVideo::all()->count();

        // When
        $this->post(route('youtube_videos.store'), $youtube_video->toArray());

        // Then
        $this->assertCount($total + 1, YoutubeVideo::all());
    }

    public function test_not_admin_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->make();

        // When
        $response = $this->post(route('youtube_videos.store'), $youtube_video->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $youtube_video = YoutubeVideo::factory()->make();

        // When
        $response = $this->post(route('youtube_videos.store'), $youtube_video->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $total = YoutubeVideo::all()->count();

        $empty = new YoutubeVideo;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $this->post(route('youtube_videos.store'), $empty->toArray());

        // Then
        $this->assertCount($total + 1, YoutubeVideo::all());
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->make([$field => null]);

        // When
        $response = $this->post(route('youtube_videos.store'), $youtube_video->toArray());

        // Then
        $response->assertSessionHasErrors($field);
    }

    public function test_store_testing_not_required_fields()
    {
        foreach ($this->required as $field) {
            $this->storeRequires($field);
        }
    }

    public function test_show()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->get(route('youtube_videos.show', $youtube_video));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('YouTube video'), $youtube_video->titulo]);
    }

    public function test_not_admin_profesor_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->get(route('youtube_videos.show', $youtube_video));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Auth
        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->get(route('youtube_videos.show', $youtube_video));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->get(route('youtube_videos.edit', $youtube_video), $youtube_video->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$youtube_video->titulo, $youtube_video->slug, __('Save')]);
    }

    public function test_not_admin_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->get(route('youtube_videos.edit', $youtube_video), $youtube_video->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->get(route('youtube_videos.edit', $youtube_video), $youtube_video->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();
        $youtube_video->titulo = 'Updated';

        // When
        $this->put(route('youtube_videos.update', $youtube_video), $youtube_video->toArray());

        // Then
        $this->assertDatabaseHas('youtube_videos', ['id' => $youtube_video->id, 'titulo' => $youtube_video->titulo]);
    }

    public function test_not_admin_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();
        $youtube_video->titulo = 'Updated';

        // When
        $response = $this->put(route('youtube_videos.update', $youtube_video), $youtube_video->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $youtube_video = YoutubeVideo::factory()->create();
        $youtube_video->titulo = 'Updated';

        // When
        $response = $this->put(route('youtube_videos.update', $youtube_video), $youtube_video->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();
        $empty = new YoutubeVideo;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('youtube_videos.update', $youtube_video), $empty->toArray());

        // Then
        $response->assertSessionDoesntHaveErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();
        $youtube_video->$field = null;

        // When
        $response = $this->put(route('youtube_videos.update', $youtube_video), $youtube_video->toArray());

        // Then
        $response->assertSessionHasErrors($field);
    }

    public function test_update_testing_not_required_fields()
    {
        foreach ($this->required as $field) {
            $this->updateRequires($field);
        }
    }

    public function test_delete()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $this->delete(route('youtube_videos.destroy', $youtube_video));

        // Then
        $this->assertDatabaseMissing('youtube_videos', $youtube_video->toArray());
    }

    public function test_not_admin_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->delete(route('youtube_videos.destroy', $youtube_video));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $youtube_video = YoutubeVideo::factory()->create();

        // When
        $response = $this->delete(route('youtube_videos.destroy', $youtube_video));

        // Then
        $response->assertRedirect(route('login'));
    }
}

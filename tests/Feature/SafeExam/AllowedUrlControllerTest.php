<?php

namespace Tests\Feature\SafeExam;

use App\Models\AllowedUrl;
use App\Models\Curso;
use App\Models\SafeExam;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class AllowedUrlControllerTest extends TestCase
{
    use DatabaseTransactions;

    private $curso = null;

    private $required = [
        'url' => 'url',
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
        $this->curso = Curso::factory()->create();
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $safe_exam = SafeExam::factory()->create([
            'curso_id' => $this->curso,
        ]);

        // When
        $response = $this->get(route('allowed_urls.create', [$safe_exam->id]));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New allowed URL'), __('Save')]);
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        $safe_exam = SafeExam::factory()->create();

        // When
        $response = $this->get(route('allowed_urls.create', [$safe_exam->id]));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $allowed_url = AllowedUrl::factory()->make();
        $total = AllowedUrl::all()->count();

        // When
        $this->post(route('allowed_urls.store'), $allowed_url->toArray());

        // Then
        $this->assertCount($total + 1, AllowedUrl::all());
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $allowed_url = AllowedUrl::factory()->make();

        // When
        $response = $this->post(route('allowed_urls.store'), $allowed_url->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $empty = new AllowedUrl;
        foreach ($this->required as $field => $faker) {
            $empty->$field = fake()->$faker();
        }

        // When
        $response = $this->post(route('allowed_urls.store'), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $allowed_url = AllowedUrl::factory()->make([$field => null]);

        // When
        $response = $this->post(route('allowed_urls.store'), $allowed_url->toArray());

        // Then
        $response->assertSessionHasErrors($field);
    }

    public function test_store_testing_not_required_fields()
    {
        foreach ($this->required as $field => $faker) {
            $this->storeRequires($field);
        }
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $allowed_url = AllowedUrl::factory()->create();

        // When
        $response = $this->get(route('allowed_urls.edit', $allowed_url), $allowed_url->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$allowed_url->url, __('Save')]);
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $allowed_url = AllowedUrl::factory()->create();

        // When
        $response = $this->get(route('allowed_urls.edit', $allowed_url), $allowed_url->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $allowed_url = AllowedUrl::factory()->create();
        $allowed_url->url = fake()->url();

        // When
        $this->put(route('allowed_urls.update', $allowed_url), $allowed_url->toArray());

        // Then
        $this->assertDatabaseHas('allowed_urls', ['id' => $allowed_url->id, 'url' => $allowed_url->url]);
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $allowed_url = AllowedUrl::factory()->create();
        $allowed_url->url = fake()->url();

        // When
        $response = $this->put(route('allowed_urls.update', $allowed_url), $allowed_url->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $allowed_url = AllowedUrl::factory()->create();
        $empty = new AllowedUrl;
        foreach ($this->required as $field => $faker) {
            $empty->$field = fake()->$faker();
        }

        // When
        $response = $this->put(route('allowed_urls.update', $allowed_url), $empty->toArray());

        // Then
        $response->assertSessionHasNoErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $allowed_url = AllowedUrl::factory()->create();
        $allowed_url->$field = null;

        // When
        $response = $this->put(route('allowed_urls.update', $allowed_url), $allowed_url->toArray());

        // Then
        $response->assertSessionHasErrors($field);
    }

    public function test_update_testing_not_required_fields()
    {
        foreach ($this->required as $field => $faker) {
            $this->updateRequires($field);
        }
    }

    public function test_delete()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $allowed_url = AllowedUrl::factory()->create();

        // When
        $this->delete(route('allowed_urls.destroy', $allowed_url));

        // Then
        $this->assertDatabaseMissing('allowed_urls', $allowed_url->toArray());
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $allowed_url = AllowedUrl::factory()->create();

        // When
        $response = $this->delete(route('allowed_urls.destroy', $allowed_url));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_duplicate()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $allowed_url = AllowedUrl::factory()->create();
        $count = AllowedUrl::count();

        // When
        $response = $this->post(route('allowed_urls.duplicate', $allowed_url));

        // Then
        $response->assertRedirect();
        $this->assertSame($count + 1, AllowedUrl::count());
    }

    public function test_not_auth_not_duplicate()
    {
        // Auth
        $this->actingAs($this->alumno);

        // Given
        $allowed_url = AllowedUrl::factory()->create();

        // When
        $response = $this->post(route('allowed_urls.duplicate', $allowed_url));

        // Then
        $response->assertForbidden();
    }
}

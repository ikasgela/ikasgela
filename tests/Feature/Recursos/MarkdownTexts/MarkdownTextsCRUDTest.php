<?php

namespace Tests\Feature\Recursos\MarkdownTexts;

use App\Models\MarkdownText;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class MarkdownTextsCRUDTest extends TestCase
{
    use DatabaseTransactions;

    private $required = [
        'titulo', 'repositorio', 'archivo',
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
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->get(route('markdown_texts.index'));

        // Then
        $response->assertSuccessful()->assertSee($markdown_text->titulo);
    }

    public function test_index_admin_filtro()
    {
        // Auth
        $this->actingAs($this->admin);

        // Given
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->post(route('markdown_texts.index.filtro', ['curso_id' => $markdown_text->curso_id]));

        // Then
        $response->assertSuccessful()->assertSee($markdown_text->titulo);
    }

    public function test_not_admin_profesor_not_index()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('markdown_texts.index'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_index()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('markdown_texts.index'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_create()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        // When
        $response = $this->get(route('markdown_texts.create'));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('New markdown text'), __('Save')]);
    }

    public function test_not_admin_profesor_not_create()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        // When
        $response = $this->get(route('markdown_texts.create'));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_create()
    {
        // Auth
        // Given
        // When
        $response = $this->get(route('markdown_texts.create'));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $markdown_text = MarkdownText::factory()->make();
        $total = MarkdownText::all()->count();

        // When
        $this->post(route('markdown_texts.store'), $markdown_text->toArray());

        // Then
        $this->assertEquals($total + 1, MarkdownText::all()->count());
    }

    public function test_not_admin_profesor_not_store()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $markdown_text = MarkdownText::factory()->make();

        // When
        $response = $this->post(route('markdown_texts.store'), $markdown_text->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_store()
    {
        // Auth
        // Given
        $markdown_text = MarkdownText::factory()->make();

        // When
        $response = $this->post(route('markdown_texts.store'), $markdown_text->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_store_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $total = MarkdownText::all()->count();

        $empty = new MarkdownText;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $this->post(route('markdown_texts.store'), $empty->toArray());

        // Then
        $this->assertCount($total + 1, MarkdownText::all());
    }

    private function storeRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $markdown_text = MarkdownText::factory()->make([$field => null]);

        // When
        $response = $this->post(route('markdown_texts.store'), $markdown_text->toArray());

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
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->get(route('markdown_texts.show', $markdown_text));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([__('Markdown text'), $markdown_text->titulo]);
    }

    public function test_not_admin_profesor_not_show()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->get(route('markdown_texts.show', $markdown_text));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_show()
    {
        // Given
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->get(route('markdown_texts.show', $markdown_text));

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_edit()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->get(route('markdown_texts.edit', $markdown_text), $markdown_text->toArray());

        // Then
        $response->assertSuccessful()->assertSeeInOrder([$markdown_text->titulo, __('Save')]);
    }

    public function test_not_admin_profesor_not_edit()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->get(route('markdown_texts.edit', $markdown_text), $markdown_text->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_edit()
    {
        // Auth
        // Given
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->get(route('markdown_texts.edit', $markdown_text), $markdown_text->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $markdown_text = MarkdownText::factory()->create();
        $markdown_text->titulo = 'Updated';

        // When
        $this->put(route('markdown_texts.update', $markdown_text), $markdown_text->toArray());

        // Then
        $this->assertDatabaseHas('markdown_texts', ['id' => $markdown_text->id, 'titulo' => $markdown_text->titulo]);
    }

    public function test_not_admin_profesor_not_update()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $markdown_text = MarkdownText::factory()->create();
        $markdown_text->titulo = 'Updated';

        // When
        $response = $this->put(route('markdown_texts.update', $markdown_text), $markdown_text->toArray());

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_update()
    {
        // Auth
        // Given
        $markdown_text = MarkdownText::factory()->create();
        $markdown_text->titulo = 'Updated';

        // When
        $response = $this->put(route('markdown_texts.update', $markdown_text), $markdown_text->toArray());

        // Then
        $response->assertRedirect(route('login'));
    }

    public function test_update_untested_required_fields()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $markdown_text = MarkdownText::factory()->create();
        $empty = new MarkdownText;
        foreach ($this->required as $field) {
            $empty->$field = '0';
        }

        // When
        $response = $this->put(route('markdown_texts.update', $markdown_text), $empty->toArray());

        // Then
        $response->assertSessionDoesntHaveErrors();
    }

    private function updateRequires(string $field)
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $markdown_text = MarkdownText::factory()->create();
        $markdown_text->$field = null;

        // When
        $response = $this->put(route('markdown_texts.update', $markdown_text), $markdown_text->toArray());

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
        $markdown_text = MarkdownText::factory()->create();

        // When
        $this->delete(route('markdown_texts.destroy', $markdown_text));

        // Then
        $this->assertDatabaseMissing('markdown_texts', $markdown_text->toArray());
    }

    public function test_not_admin_profesor_not_delete()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->delete(route('markdown_texts.destroy', $markdown_text));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_delete()
    {
        // Auth
        // Given
        $markdown_text = MarkdownText::factory()->create();

        // When
        $response = $this->delete(route('markdown_texts.destroy', $markdown_text));

        // Then
        $response->assertRedirect(route('login'));
    }
}

<?php

namespace Tests\Feature\Recursos\Selectors;

use App\Models\Selector;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

class SelectorsExtraTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    public function test_duplicar()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $selector = Selector::factory()->create();
        $total = Selector::all()->count();

        // When
        $this->post(route('selectors.duplicar', $selector));

        // Then
        $this->assertEquals($total + 1, Selector::all()->count());
    }

    public function test_not_admin_profesor_not_duplicar()
    {
        // Auth
        $this->actingAs($this->not_admin_profesor);

        // Given
        $selector = Selector::factory()->create();

        // When
        $response = $this->post(route('selectors.duplicar', $selector));

        // Then
        $response->assertForbidden();
    }

    public function test_not_auth_not_duplicar()
    {
        // Auth
        // Given
        $selector = Selector::factory()->create();

        // When
        $response = $this->post(route('selectors.duplicar', $selector));

        // Then
        $response->assertRedirect(route('login'));
    }
}

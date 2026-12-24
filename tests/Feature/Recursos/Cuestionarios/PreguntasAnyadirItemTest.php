<?php

namespace Tests\Feature\Recursos\Cuestionarios;

use App\Models\Pregunta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreguntasAnyadirItemTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    #[Test]
    public function anyadir_item_a_pregunta()
    {
        // Auth
        $this->actingAs($this->profesor);

        // Given
        $pregunta = Pregunta::factory()->create();

        // When
        $response = $this->get(route('items.anyadir', $pregunta));

        // Then
        $response->assertSuccessful()->assertSeeInOrder([
            __('New item'),
            $pregunta->titulo,
            __('Save'),
        ]);
    }
}

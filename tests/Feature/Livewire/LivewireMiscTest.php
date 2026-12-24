<?php

namespace Tests\Feature\Livewire;

use App\Livewire\BotonAccion;
use App\Livewire\ExportarUsuario;
use App\Models\Actividad;
use App\Models\Tarea;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireMiscTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUsuarios();
    }

    public function test_boton_accion_render()
    {
        $actividad = Actividad::factory()->create();
        $tarea = Tarea::factory()->create([
            'user_id' => $this->alumno->id,
            'actividad_id' => $actividad->id,
        ]);

        Livewire::actingAs($this->alumno)
            ->test(BotonAccion::class, [
                'actividad' => $actividad,
                'tarea' => $tarea,
            ])
            ->assertOk();
    }

    public function test_exportar_usuario_render_no_export()
    {
        Livewire::actingAs($this->alumno)
            ->test(ExportarUsuario::class)
            ->assertOk()
            ->assertSet('exporting', false)
            ->assertSet('already_exported', false);
    }

    public function test_exportar_usuario_export()
    {
        Livewire::actingAs($this->alumno)
            ->test(ExportarUsuario::class)
            ->call('export')
            ->assertSet('exporting', true);
    }
}

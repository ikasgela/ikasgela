<?php

namespace Tests\Unit;

use App\Http\Controllers\ProfesorController;
use App\Livewire\TarjetaIntellij;
use App\Models\Actividad;
use App\Models\Criteria;
use App\Models\CriteriaGroup;
use App\Models\Curso;
use App\Models\File;
use App\Models\FileResource;
use App\Models\FlashDeck;
use App\Models\IntellijProject;
use App\Models\Role;
use App\Models\Rubric;
use App\Models\Tarea;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemainingMethodsCoverageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_profesor_jplag_download_returns_response()
    {
        $controller = new ProfesorController;
        $tarea = Tarea::factory()->create();

        $result = $controller->jplag_download($tarea);

        $this->assertNotNull($result);
    }

    public function test_flash_deck_pivote_throws_error_with_no_matching_rubric()
    {
        $flashDeck = FlashDeck::factory()->create();
        $actividad = Actividad::factory()->create();

        $this->expectException(\ErrorException::class);
        $flashDeck->pivote($actividad);
    }

    public function test_jplag_runner_method_runs_with_faked_process()
    {
        Process::fake([
            '*' => Process::result(output: 'ok', exitCode: 0),
        ]);
        Storage::fake('temp');

        $curso = Curso::factory()->create();
        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = Actividad::factory()->create(['unidad_id' => $unidad->id]);
        $actividad = Actividad::factory()->create([
            'unidad_id' => $unidad->id,
            'plantilla_id' => $plantilla->id,
        ]);
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['name' => 'alumno'], ['description' => 'Alumno']));
        $curso->users()->attach($user);
        $tarea = Tarea::factory()->create([
            'actividad_id' => $actividad->id,
            'user_id' => $user->id,
        ]);

        $project = IntellijProject::factory()->create([
            'curso_id' => $curso->id,
            'open_with' => 'idea',
        ]);
        $actividad->intellij_projects()->attach($project);

        $directorio = '/jplag';
        Storage::disk('temp')->makeDirectory($directorio);
        $ruta = Storage::disk('temp')->path($directorio);

        $controller = new ProfesorController;
        $controller->run_jplag($tarea, $ruta, $directorio);

        // La copia del alumno activo forma parte de la cohorte: se clona la plantilla
        Process::assertRan(fn ($process) => str_contains($process->command, '__template'));
        Process::assertRan(fn ($process) => str_contains($process->command, 'java -jar /opt/jplag.jar'));
    }

    public function test_jplag_runner_cohort_excludes_blocked_and_unenrolled_users()
    {
        Process::fake([
            '*' => Process::result(output: 'ok', exitCode: 0),
        ]);
        Storage::fake('temp');

        $curso = Curso::factory()->create();
        $unidad = Unidad::factory()->create(['curso_id' => $curso->id]);
        $plantilla = Actividad::factory()->create(['unidad_id' => $unidad->id, 'plantilla' => true]);
        $rol = Role::firstOrCreate(['name' => 'alumno'], ['description' => 'Alumno']);

        // Alumno activo: matriculado, con rol alumno y sin bloquear
        $activo = User::factory()->create();
        $activo->roles()->attach($rol);
        $curso->users()->attach($activo);

        // Alumno bloqueado: sigue matriculado pero bloqueado
        $bloqueado = User::factory()->create();
        $bloqueado->roles()->attach($rol);
        $curso->users()->attach($bloqueado);
        $bloqueado->update(['blocked_date' => now()]);

        // Alumno desmatriculado: ya no está asociado al curso
        $desmatriculado = User::factory()->create();
        $desmatriculado->roles()->attach($rol);
        $curso->users()->attach($desmatriculado);
        $curso->users()->detach($desmatriculado);

        $usuarios = [
            'activo' => $activo,
            'bloqueado' => $bloqueado,
            'desmatriculado' => $desmatriculado,
        ];

        $tarea = null;
        foreach ($usuarios as $clave => $usuario) {
            $actividad = Actividad::factory()->create([
                'unidad_id' => $unidad->id,
                'plantilla_id' => $plantilla->id,
            ]);
            $project = IntellijProject::factory()->create([
                'curso_id' => $curso->id,
                'repositorio' => "root/plantilla-{$clave}",
            ]);
            $actividad->intellij_projects()->attach($project, [
                'fork' => $usuario->username . '/copia-' . $clave,
                'fork_status' => 2,
            ]);
            $tareaUsuario = Tarea::factory()->create([
                'actividad_id' => $actividad->id,
                'user_id' => $usuario->id,
            ]);
            if ($clave === 'activo') {
                $tarea = $tareaUsuario;
            }
        }

        // Gitea: cada repositorio devuelto tiene como owner el segmento del path
        Http::fake(function (Request $request) {
            $partes = array_values(array_filter(
                explode('/', parse_url($request->url(), PHP_URL_PATH) ?? '')
            ));
            $owner = $partes[3] ?? 'root';
            $name = $partes[4] ?? 'repositorio';

            return Http::response([
                'id' => 1,
                'name' => $name,
                'description' => 'Repositorio de prueba',
                'clone_url' => "http://gitea:3000/{$owner}/{$name}.git",
                'full_name' => "{$owner}/{$name}",
                'html_url' => "http://gitea:3000/{$owner}/{$name}",
                'template' => true,
                'owner' => ['login' => $owner],
            ], 200);
        });

        $directorio = '/jplag-cohorte';
        Storage::disk('temp')->makeDirectory($directorio);
        $ruta = Storage::disk('temp')->path($directorio);

        $controller = new ProfesorController;
        $controller->run_jplag($tarea, $ruta, $directorio);

        // El fork del alumno activo sí se incluye en el análisis
        Process::assertRan(fn ($process) => str_contains($process->command, $activo->username . '@'));

        // El fork del alumno bloqueado no se incluye
        Process::assertNotRan(fn ($process) => str_contains($process->command, $bloqueado->username . '@'));

        // El fork del alumno desmatriculado no se incluye
        Process::assertNotRan(fn ($process) => str_contains($process->command, $desmatriculado->username . '@'));
    }

    public function test_tarjeta_intellij_fork_when_already_forking()
    {
        $curso = Curso::factory()->create();
        $actividad = Actividad::factory()->create([
            'unidad_id' => Unidad::factory()->create(['curso_id' => $curso->id])->id,
        ]);
        $project = IntellijProject::factory()->create(['curso_id' => $curso->id]);
        $actividad->intellij_projects()->attach($project, [
            'fork_status' => 1,
            'fork' => 'owner/repo',
        ]);
        $attached = $actividad->intellij_projects()->find($project->id);

        $component = new TarjetaIntellij;
        $component->actividad = $actividad;
        $component->intellij_project = $attached;
        $component->fork_status = 1;
        $component->fork();

        $this->assertSame(1, $component->fork_status);
    }

    public function test_tarjeta_intellij_forked_updates_state()
    {
        $curso = Curso::factory()->create();
        $actividad = Actividad::factory()->create([
            'unidad_id' => Unidad::factory()->create(['curso_id' => $curso->id])->id,
        ]);
        $project = IntellijProject::factory()->create(['curso_id' => $curso->id]);
        $actividad->intellij_projects()->attach($project, [
            'fork_status' => 2,
            'fork' => 'owner/repo',
        ]);

        $component = new class extends TarjetaIntellij
        {
            public function dispatch($event, ...$params)
            {
                return null;
            }
        };
        $component->actividad = $actividad;
        $component->intellij_project = $actividad->intellij_projects()->find($project->id);
        $component->forked(['intellij_project' => ['id' => $project->id]]);

        $this->assertSame(2, $component->fork_status);
    }

    public function test_rubric_duplicar_con_curso_destino()
    {
        // Given
        $curso_destino = Curso::factory()->create();
        $rubric = Rubric::factory()->create();
        $cg = CriteriaGroup::factory()->create(['rubric_id' => $rubric->id]);
        Criteria::factory()->create(['criteria_group_id' => $cg->id]);

        // When
        $clon = $rubric->duplicar($curso_destino);

        // Then
        $this->assertNotEquals($rubric->id, $clon->id);
        $this->assertEquals($curso_destino->id, $clon->curso_id);
        $this->assertEquals(1, $clon->criteria_groups()->count());

        // UUIDs regenerados en grupos y criterios
        $cgClon = $clon->criteria_groups()->first();
        $this->assertNotEquals($cg->orden, $cgClon->orden);
        $this->assertNotEquals(
            $cg->criterias()->first()->orden,
            $cgClon->criterias()->first()->orden
        );
    }

    public function test_file_resource_duplicar_con_curso_destino()
    {
        // Given
        Storage::fake('s3');

        $curso_destino = Curso::factory()->create();
        $file_resource = FileResource::factory()->create();
        $old_path = 'subdir/myfile.pdf';
        File::factory()->create([
            'uploadable_id' => $file_resource->id,
            'uploadable_type' => FileResource::class,
            'path' => $old_path,
        ]);
        Storage::disk('s3')->put('documents/' . $old_path, 'file content');

        // When
        $clon = $file_resource->duplicar($curso_destino);

        // Then
        $this->assertNotEquals($file_resource->id, $clon->id);
        $this->assertEquals($curso_destino->id, $clon->curso_id);

        $clonedFile = $clon->files()->first();
        $this->assertNotEquals($old_path, $clonedFile->path);
        Storage::disk('s3')->assertExists('documents/' . $clonedFile->path);
    }
}

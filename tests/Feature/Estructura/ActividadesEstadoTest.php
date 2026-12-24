<?php

namespace Tests\Feature\Estructura;

use App\Http\Controllers\ActividadController;
use App\Models\Actividad;
use App\Models\Curso;
use App\Models\Role;
use App\Models\Tarea;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Override;
use Tests\TestCase;

/**
 * Tests for ActividadController::actualizarEstado, clonarActividad, archivarTarea,
 * bloquearRepositorios (private), mostrarSiguienteActividad (private)
 */
class ActividadesEstadoTest extends TestCase
{
    use DatabaseTransactions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        parent::crearUsuarios();
    }

    private function crearTareaConCursoActual(int $estado = 10): array
    {
        $actividad = Actividad::factory()->create(['plantilla' => false]);
        $actividad->unidad->curso->update(['silence_notifications' => true]);
        $curso = $actividad->unidad->curso;

        // Attach actividad to alumno
        $this->alumno->actividades()->attach($actividad, ['estado' => $estado]);
        $tarea = Tarea::where('user_id', $this->alumno->id)->where('actividad_id', $actividad->id)->first();

        // Set curso_actual for alumno
        setting_usuario(['curso_actual' => $curso->id], $this->alumno);

        return compact('actividad', 'curso', 'tarea');
    }

    // ===== actualizarEstado - case 20: start =====
    public function test_actualizar_estado_case20()
    {
        $this->actingAs($this->alumno);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(10);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 20,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(20, $tarea->estado);
    }

    // ===== actualizarEstado - case 30: submit =====
    public function test_actualizar_estado_case30()
    {
        $this->actingAs($this->alumno);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(20);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 30,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(30, $tarea->estado);
    }

    // ===== actualizarEstado - case 31: reset =====
    public function test_actualizar_estado_case31_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(30);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 31,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(20, $tarea->estado);
    }

    // ===== actualizarEstado - case 32: reopen =====
    public function test_actualizar_estado_case32_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(30);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 32,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(20, $tarea->estado);
    }

    // ===== actualizarEstado - case 40: revisada OK =====
    public function test_actualizar_estado_case40_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(30);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Great job!',
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(40, $tarea->estado);
    }

    // ===== actualizarEstado - case 41: revisada ERROR =====
    public function test_actualizar_estado_case41_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(30);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 41,
            'puntuacion' => 50,
            'feedback' => 'Fix this.',
        ]);

        $response->assertRedirect();
    }

    // ===== actualizarEstado - case 42: auto-avance =====
    public function test_actualizar_estado_case42_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(30);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 42,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(42, $tarea->estado);
    }

    // ===== actualizarEstado - case 50 =====
    public function test_actualizar_estado_case50_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(40);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 50,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(50, $tarea->estado);
    }

    // ===== actualizarEstado - case 60: archive =====
    public function test_actualizar_estado_case60_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(40);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 60,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(60, $tarea->estado);
    }

    // ===== actualizarEstado - case 62 =====
    public function test_actualizar_estado_case62_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(40);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 62,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(62, $tarea->estado);
    }

    // ===== actualizarEstado - case 63: ampliar plazo =====
    public function test_actualizar_estado_case63_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(20);
        $actividad->update(['fecha_limite' => now()->subDays(1)]);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 63,
            'ampliacion_plazo' => 7,
        ]);

        $response->assertRedirect();
    }

    // ===== actualizarEstado - case 64: auto-avance y archivada =====
    public function test_actualizar_estado_case64_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(20);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 64,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(64, $tarea->estado);
    }

    // ===== actualizarEstado - case 70: toggle final =====
    public function test_actualizar_estado_case70_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(10);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);
        $originalFinal = $actividad->final;

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 70,
        ]);

        $response->assertRedirect();
        $actividad->refresh();
        $this->assertNotEquals($originalFinal, $actividad->final);
    }

    // ===== Seguridad: autoevaluación =====
    public function test_actualizar_estado_student_cannot_self_grade()
    {
        $this->actingAs($this->alumno);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(30);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Self grading',
        ]);

        $response->assertForbidden();
        $tarea->refresh();
        $this->assertEquals(30, $tarea->estado);
        $this->assertNull($tarea->puntuacion);
    }

    public function test_actualizar_estado_student_cannot_use_auto_advance_on_manual_activity()
    {
        $this->actingAs($this->alumno);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(20);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 64,
        ]);

        $response->assertForbidden();
        $tarea->refresh();
        $this->assertEquals(20, $tarea->estado);
        $this->assertNull($tarea->puntuacion);
    }

    public function test_actualizar_estado_student_auto_advance_allowed_on_auto_avance_activity()
    {
        $this->actingAs($this->alumno);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(20);
        $actividad->update(['auto_avance' => true, 'puntuacion' => 10]);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 64,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(64, $tarea->estado);
        $this->assertEquals(10, $tarea->puntuacion);
    }

    // ===== Seguridad: validación de puntuación =====
    public function test_actualizar_estado_score_above_max_rejected()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(30);
        $actividad->update(['puntuacion' => 10]);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 40,
            'puntuacion' => 999,
            'feedback' => 'Cheating',
        ]);

        $response->assertStatus(400);
        $tarea->refresh();
        $this->assertEquals(30, $tarea->estado);
        $this->assertNull($tarea->puntuacion);
    }

    // ===== Seguridad: ampliación de plazo =====
    public function test_actualizar_estado_student_cannot_extend_deadline_on_active_activity()
    {
        $this->actingAs($this->alumno);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(20);
        $actividad->update(['fecha_limite' => now()->addDays(5)]);
        $original = $actividad->fecha_limite->toDateTimeString();

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 63,
            'ampliacion_plazo' => 7,
        ]);

        $response->assertStatus(400);
        $actividad->refresh();
        $this->assertEquals($original, $actividad->fecha_limite->toDateTimeString());
    }

    public function test_actualizar_estado_student_cannot_extend_deadline_beyond_cap()
    {
        $this->actingAs($this->alumno);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(20);
        $actividad->unidad->curso->update(['plazo_actividad' => 10]);
        $actividad->update(['fecha_limite' => now()->subDays(1)]);
        $original = $actividad->fecha_limite->toDateTimeString();

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 63,
            'ampliacion_plazo' => 3650,
        ]);

        $response->assertStatus(400);
        $actividad->refresh();
        $this->assertEquals($original, $actividad->fecha_limite->toDateTimeString());
    }

    // ===== Seguridad: toggle final solo staff =====
    public function test_actualizar_estado_student_cannot_toggle_final()
    {
        $this->actingAs($this->alumno);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(10);
        $originalFinal = $actividad->final;

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 70,
        ]);

        $response->assertForbidden();
        $actividad->refresh();
        $this->assertEquals($originalFinal, $actividad->final);
    }

    // ===== actualizarEstado - case 10: undo pending =====
    public function test_actualizar_estado_case10_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(11);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 10,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(10, $tarea->estado);
    }

    // ===== actualizarEstado - case 21: reopen from 41 =====
    public function test_actualizar_estado_case21_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(41);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 21,
        ]);

        $response->assertRedirect();
        $tarea->refresh();
        $this->assertEquals(21, $tarea->estado);
    }

    // ===== actualizarEstado - mostrarSiguienteActividad (case 71) =====
    public function test_actualizar_estado_case71_admin()
    {
        $this->actingAs($this->not_profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(20);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->not_profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 71,
        ]);

        $response->assertRedirect();
    }

    // ===== actualizarEstado - profesor redirect path =====
    public function test_actualizar_estado_as_profesor()
    {
        $this->actingAs($this->profesor);
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(10);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->profesor);

        $response = $this->put(route('actividades.estado', $tarea), [
            'nuevoestado' => 20,
        ]);

        $response->assertRedirect();
    }

    // ===== clonarActividad =====
    public function test_clonar_actividad()
    {
        $actividad = Actividad::factory()->create(['plantilla' => true]);
        $controller = new ActividadController;
        $clon = $controller->clonarActividad($actividad);
        $this->assertNotNull($clon);
        $this->assertEquals($actividad->id, $clon->plantilla_id);
    }

    // ===== archivarTarea =====
    public function test_archivar_tarea()
    {
        ['actividad' => $actividad, 'tarea' => $tarea] = $this->crearTareaConCursoActual(40);
        setting_usuario(['curso_actual' => $actividad->unidad->curso->id], $this->alumno);

        $controller = new ActividadController;
        $tarea->estado = 60;
        $controller->archivarTarea($tarea, $actividad, $this->alumno);
        $this->assertTrue(true);
    }

    // ===== actualizarEstado - profesor: encadenado entre alumnos (filtro R) =====

    private function crearAlumnoEnCurso(Curso $curso, string $nombre, string $apellido): User
    {
        $alumno = User::factory()->create(['name' => $nombre, 'surname' => $apellido]);
        $alumno->roles()->attach(Role::where('name', 'alumno')->first());
        $alumno->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $alumno);

        return $alumno;
    }

    private function crearTareaPendiente(Curso $curso, User $alumno, int $estado = 30, ?string $tags = null): Tarea
    {
        $actividad = Actividad::factory()->create([
            'plantilla' => false,
            'auto_avance' => false,
            'puntuacion' => 100,
            'tags' => $tags,
            'unidad_id' => Unidad::factory()->create(['curso_id' => $curso->id])->id,
        ]);

        $alumno->actividades()->attach($actividad, ['estado' => $estado]);

        return Tarea::where('user_id', $alumno->id)
            ->where('actividad_id', $actividad->id)
            ->first();
    }

    public function test_actualizar_estado_profesor_salta_al_siguiente_alumno_con_pendientes()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session(['profesor_filtro_alumnos' => 'R']);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        $alumno2 = $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1 = $this->crearTareaPendiente($curso, $alumno1);
        $tarea2 = $this->crearTareaPendiente($curso, $alumno2);

        $response = $this->put(route('actividades.estado', $tarea1), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Correcto',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno2->id,
            'tarea' => $tarea2->id,
        ]));
    }

    public function test_actualizar_estado_profesor_voltea_al_primer_alumno_con_pendientes()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session(['profesor_filtro_alumnos' => 'R']);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        $alumno2 = $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1 = $this->crearTareaPendiente($curso, $alumno1);
        $tarea2 = $this->crearTareaPendiente($curso, $alumno2);

        // Revisada con error (vuelve a 20, deja de ser pendiente)
        $response = $this->put(route('actividades.estado', $tarea2), [
            'nuevoestado' => 41,
            'puntuacion' => 50,
            'feedback' => 'Pulir',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno1->id,
            'tarea' => $tarea1->id,
        ]));
    }

    public function test_actualizar_estado_profesor_sin_otro_pendiente_va_al_panel_de_tareas()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session(['profesor_filtro_alumnos' => 'R']);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        // Matriculado pero sin ninguna pendiente
        $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1 = $this->crearTareaPendiente($curso, $alumno1);

        $response = $this->put(route('actividades.estado', $tarea1), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Correcto',
        ]);

        $response->assertRedirect(route('profesor.tareas', ['user' => $alumno1->id]));
    }

    public function test_actualizar_estado_profesor_sin_filtro_r_no_salta_entre_alumnos()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session(['profesor_filtro_alumnos' => 'A']);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        $alumno2 = $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1 = $this->crearTareaPendiente($curso, $alumno1);
        $this->crearTareaPendiente($curso, $alumno2);

        $response = $this->put(route('actividades.estado', $tarea1), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Correcto',
        ]);

        $response->assertRedirect(route('profesor.tareas', ['user' => $alumno1->id]));
    }

    public function test_actualizar_estado_profesor_sequeda_en_el_mismo_alumno_si_tiene_mas_pendientes()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session(['profesor_filtro_alumnos' => 'R']);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1 = $this->crearTareaPendiente($curso, $alumno1);
        $tarea2 = $this->crearTareaPendiente($curso, $alumno1);

        $response = $this->put(route('actividades.estado', $tarea1), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Correcto',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno1->id,
            'tarea' => $tarea2->id,
        ]));
    }

    // ===== actualizarEstado - filtro E: prioridad de exámenes =====
    /**
     * Con los filtros R y E, si el alumno tiene pendientes de examen y
     * normales, la revisión de una normal redirige a la primera pendiente de
     * examen del propio alumno
     */
    public function test_actualizar_estado_profesor_e_abre_examen_si_hay_pendiente_de_examen()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session([
            'profesor_filtro_alumnos' => 'R',
            'profesor_filtro_actividades_examen' => 'E',
        ]);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');

        $tarea_examen = $this->crearTareaPendiente($curso, $alumno1, 30, 'examen');
        $tarea_normal = $this->crearTareaPendiente($curso, $alumno1);

        $response = $this->put(route('actividades.estado', $tarea_normal), [
            'nuevoestado' => 41,
            'puntuacion' => 50,
            'feedback' => 'Revisa',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno1->id,
            'tarea' => $tarea_examen->id,
        ]));
    }

    /**
     * Con los filtros R y E, si al revisar el alumno ya no tiene pendientes de
     * examen, se abre la primera pendiente normal
     */
    public function test_actualizar_estado_profesor_e_sin_examen_pendiente_abre_normal()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session([
            'profesor_filtro_alumnos' => 'R',
            'profesor_filtro_actividades_examen' => 'E',
        ]);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');

        $tarea_examen = $this->crearTareaPendiente($curso, $alumno1, 30, 'examen');
        $tarea_normal = $this->crearTareaPendiente($curso, $alumno1);

        $response = $this->put(route('actividades.estado', $tarea_examen), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Correcto',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno1->id,
            'tarea' => $tarea_normal->id,
        ]));
    }

    /**
     * Con los filtros R y E, al agotar las pendientes de un alumno se salta al
     * siguiente alumno con pendientes y se abre la suya de examen (prioridad)
     */
    public function test_actualizar_estado_profesor_e_salta_al_siguiente_alumno_y_abre_su_examen()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session([
            'profesor_filtro_alumnos' => 'R',
            'profesor_filtro_actividades_examen' => 'E',
        ]);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        $alumno2 = $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1 = $this->crearTareaPendiente($curso, $alumno1);
        $tarea2_examen = $this->crearTareaPendiente($curso, $alumno2, 30, 'examen');
        $tarea2_normal = $this->crearTareaPendiente($curso, $alumno2);

        $response = $this->put(route('actividades.estado', $tarea1), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Correcto',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno2->id,
            'tarea' => $tarea2_examen->id,
        ]));
    }

    /**
     * Con los filtros R y E, si el siguiente alumno solo tiene pendientes
     * normales (sin exámenes), se abre la primera normal
     */
    public function test_actualizar_estado_profesor_e_salta_al_siguiente_alumno_y_sin_examen_abre_normal()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session([
            'profesor_filtro_alumnos' => 'R',
            'profesor_filtro_actividades_examen' => 'E',
        ]);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        $alumno2 = $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1 = $this->crearTareaPendiente($curso, $alumno1, 30, 'examen');
        $tarea2 = $this->crearTareaPendiente($curso, $alumno2);

        $response = $this->put(route('actividades.estado', $tarea1), [
            'nuevoestado' => 41,
            'puntuacion' => 50,
            'feedback' => 'Revisa',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno2->id,
            'tarea' => $tarea2->id,
        ]));
    }

    /**
     * La prioridad de exámenes viene del filtro E: con filtro A (ver todos) y
     * E, la revisión de una normal también redirige a la pendiente de examen
     * del propio alumno
     */
    public function test_actualizar_estado_profesor_filtro_a_con_e_abre_examen_si_hay_pendiente_de_examen()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session([
            'profesor_filtro_alumnos' => 'A',
            'profesor_filtro_actividades_examen' => 'E',
        ]);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');

        $tarea_examen = $this->crearTareaPendiente($curso, $alumno1, 30, 'examen');
        $tarea_normal = $this->crearTareaPendiente($curso, $alumno1);

        $response = $this->put(route('actividades.estado', $tarea_normal), [
            'nuevoestado' => 41,
            'puntuacion' => 50,
            'feedback' => 'Revisa',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno1->id,
            'tarea' => $tarea_examen->id,
        ]));
    }

    /**
     * Con los filtros R y E, la cadena agota antes los exámenes de todo el
     * curso: si al agotar los exámenes de A este le quedan normales pero B aún
     * tiene exámenes, se abre la primera pendiente de examen de B (no la
     * normal de A)
     */
    public function test_actualizar_estado_profesor_e_revisa_examen_del_otro_alumno_aunque_el_actual_tenga_normales()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session([
            'profesor_filtro_alumnos' => 'R',
            'profesor_filtro_actividades_examen' => 'E',
        ]);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        $alumno2 = $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1_examen = $this->crearTareaPendiente($curso, $alumno1, 30, 'examen');
        $tarea1_normal = $this->crearTareaPendiente($curso, $alumno1);
        $tarea2_examen = $this->crearTareaPendiente($curso, $alumno2, 30, 'examen');

        $response = $this->put(route('actividades.estado', $tarea1_examen), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Correcto',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno2->id,
            'tarea' => $tarea2_examen->id,
        ]));
    }

    /**
     * Con los filtros R y E y sin exámenes pendientes en el curso, al agotar
     * las normales de un alumno se salta al siguiente alumno con pendientes
     * normales (nivel normales entre alumnos)
     */
    public function test_actualizar_estado_profesor_e_revisa_normal_del_siguiente_alumno_sin_examen_en_el_curso()
    {
        $this->actingAs($this->profesor);

        $curso = Curso::factory()->create(['silence_notifications' => true]);
        $this->profesor->cursos()->syncWithoutDetaching($curso);
        setting_usuario(['curso_actual' => $curso->id], $this->profesor);
        session([
            'profesor_filtro_alumnos' => 'R',
            'profesor_filtro_actividades_examen' => 'E',
        ]);

        $alumno1 = $this->crearAlumnoEnCurso($curso, 'Primer', 'Apellido1');
        $alumno2 = $this->crearAlumnoEnCurso($curso, 'Segund', 'Apellido2');

        $tarea1 = $this->crearTareaPendiente($curso, $alumno1);
        $tarea2 = $this->crearTareaPendiente($curso, $alumno2);

        $response = $this->put(route('actividades.estado', $tarea1), [
            'nuevoestado' => 40,
            'puntuacion' => 100,
            'feedback' => 'Correcto',
        ]);

        $response->assertRedirect(route('profesor.revisar', [
            'user' => $alumno2->id,
            'tarea' => $tarea2->id,
        ]));
    }

    // ===== actualizarEstado - not authenticated =====
    public function test_actualizar_estado_not_auth()
    {
        $actividad = Actividad::factory()->create(['plantilla' => false]);
        $tarea = Tarea::factory()->create(['actividad_id' => $actividad->id, 'estado' => 10]);

        $response = $this->put(route('actividades.estado', $tarea), ['nuevoestado' => 20]);
        $response->assertRedirect(route('login'));
    }
}

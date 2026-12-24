<?php

namespace App\Http\Controllers;

use App\Exports\ActividadesCursoExport;
use App\Jobs\RunJPlag;
use App\Mail\ActividadAsignada;
use App\Mail\FeedbackRecibido;
use App\Mail\PlazoAmpliado;
use App\Mail\TareaEnviada;
use App\Models\Actividad;
use App\Models\CacheClear;
use App\Models\Curso;
use App\Models\Qualification;
use App\Models\Registro;
use App\Models\Tarea;
use App\Models\Unidad;
use App\Models\User;
use App\Traits\InformeActividadesCurso;
use App\Traits\PaginarUltima;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ActividadController extends Controller
{
    use InformeActividadesCurso;
    use PaginarUltima;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:profesor|admin')->except(['actualizarEstado', 'preview']);
    }

    public function index(Request $request)
    {
        $cursos = Curso::orderBy('nombre')->get();

        $request->validate([
            'curso_id' => 'numeric|integer',
        ]);

        if (request('curso_id') >= -1) {
            session(['filtrar_curso_actual' => request('curso_id')]);
        } elseif (empty(session('filtrar_curso_actual'))) {
            session(['filtrar_curso_actual' => Auth::user()->curso_actual()?->id]);
        }

        if (session('filtrar_curso_actual') == -1) {
            $results = Actividad::query();
        } else {
            $results = Actividad::whereHas('unidad', fn ($query) => $query->where('curso_id', session('filtrar_curso_actual')));
        }

        $actividades = $this->paginate_ultima($results, config('ikasgela.pagination_medium'));

        session(['ubicacion' => 'actividades.index']);

        $ids = $actividades->pluck('id')->toArray();

        $todas_unidades = Unidad::orderBy('curso_id')->orderBy('orden')->get();

        return view('actividades.index', compact(['actividades', 'ids', 'todas_unidades', 'cursos']));
    }

    public function export()
    {
        if (!config('ikasgela.excel_report_enabled')) {
            abort(404);
        }

        return Excel::download(new ActividadesCursoExport, 'actividades.xlsx');
    }

    public function plantillas(Request $request)
    {
        session(['ubicacion' => 'actividades.plantillas']);

        $unidades = Unidad::cursoActual()->orderBy('orden')->get();

        $todas_unidades = Unidad::orderBy('curso_id')->orderBy('orden')->get();

        if ($request->has('unidad_id_disponibles')) {
            session(['profesor_unidad_id_disponibles' => $request->input('unidad_id_disponibles')]);
        }

        if ($request->has('filtro_etiquetas')) {
            if (request('filtro_etiquetas') == 'N') {
                session(['profesor_filtro_actividades_etiquetas' => '']);
                session(['tags_actividades' => []]);
            }
        }

        if ($request->has('tag_actividad')) {
            session(['profesor_filtro_actividades_etiquetas' => 'S']);
            session()->push('tags_actividades', request('tag_actividad'));
        }

        if ($request->has('profesor_no_paginar')) {
            if (session('profesor_actividades_no_paginar') == 'S') {
                session(['profesor_actividades_no_paginar' => '']);
            } else {
                session(['profesor_actividades_no_paginar' => 'S']);
            }
        }

        $actividades = $this->obtenerPlantillas();

        $ids = $actividades->pluck('id')->toArray();

        return view('actividades.plantillas', compact(['actividades', 'unidades', 'ids', 'todas_unidades']));
    }

    public function create()
    {
        $unidades = Unidad::cursoActual()->orderBy('orden')->get();
        $actividades = Actividad::cursoActual()->plantilla()->orderBy('slug')->orderBy('id')->get();
        $qualifications = Qualification::cursoActual()->orderBy('name')->get();

        return view('actividades.create', compact(['unidades', 'actividades', 'qualifications']));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'unidad_id' => 'required',
            'nombre' => 'required',
        ]);

        $actividad = Actividad::create([
            'unidad_id' => request('unidad_id'),

            'nombre' => $request->input('nombre'),
            'descripcion' => $request->input('descripcion'),
            'puntuacion' => $request->input('puntuacion'),

            'plantilla' => $request->has('plantilla'),
            'final' => $request->has('final'),
            'auto_avance' => $request->has('auto_avance'),

            'slug' => Str::slug(request('nombre')),

            'siguiente_id' => request('siguiente_id'),

            'qualification_id' => request('qualification_id'),

            'fecha_disponibilidad' => request('fecha_disponibilidad'),
            'fecha_entrega' => request('fecha_entrega'),
            'fecha_limite' => request('fecha_limite'),

            'fecha_comienzo' => request('fecha_comienzo'),
            'fecha_finalizacion' => request('fecha_finalizacion'),

            'destacada' => $request->has('destacada'),
            'tags' => request('tags'),

            'multiplicador' => request('multiplicador'),
        ]);

        $actividad->orden = $actividad->id;
        $actividad->save();

        return retornar();
    }

    protected $table = 'actividades';

    public function show(Actividad $actividad)
    {
        $ids = $actividad->recursos->pluck('pivot.orden')->toArray();

        return view('actividades.show', compact(['actividad', 'ids']));
    }

    public function preview(Actividad $actividad)
    {
        $user = Auth::user();

        // El alumno solo ve plantillas o su propia instancia (tarea); los otros roles, libremente
        $tieneTarea = $user->hasRole('alumno') && Tarea::where('user_id', $user->id)
            ->where('actividad_id', $actividad->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($user->hasAnyRole(['admin', 'profesor']) || $actividad->plantilla || $tieneTarea) {

            $feedbacks = $actividad->feedbacks()->orderBy('orden')->get();
            $ids = $feedbacks->pluck('id')->toArray();
            $jplags = [];
            $tarea = null;

            $actividades = $this->obtenerPlantillas();
            $actividades_ids = $actividades->pluck('id')->toArray();
            $actual = array_search($actividad->id, $actividades_ids);

            return view('actividades.preview', compact(['actividad', 'feedbacks', 'ids', 'jplags', 'tarea', 'actividades_ids', 'actual']));
        } else {
            abort(404, __('Activity not found.'));
        }
    }

    public function edit(Actividad $actividad)
    {
        $curso = $actividad->load('unidad.curso')->unidad->curso;
        $unidades = $curso->unidades()->orderBy('orden')->get();
        $siguiente = $actividad->siguiente;
        $actividades = $curso->actividades()
            ->where('actividades.id', '!=', $actividad->id)
            ->orderBy('slug')->orderBy('id')->get();
        $plantillas = $curso->actividades()
            ->plantilla()
            ->where('actividades.id', '!=', $actividad->id)
            ->orderBy('slug')->orderBy('id')->get();
        $qualifications = $curso->qualifications()->orderBy('name')->get();

        return view('actividades.edit', compact(['actividad', 'unidades', 'actividades', 'plantillas', 'qualifications']));
    }

    public function update(Request $request, Actividad $actividad)
    {
        $this->validate($request, [
            'unidad_id' => 'required',
            'nombre' => 'required',
        ]);

        $actividad->update([
            'unidad_id' => $request->input('unidad_id'),

            'nombre' => $request->input('nombre'),
            'descripcion' => $request->input('descripcion'),
            'puntuacion' => $request->input('puntuacion'),

            'plantilla' => $request->has('plantilla'),
            'final' => $request->has('final'),
            'auto_avance' => $request->has('auto_avance'),

            'siguiente_id' => $request->input('siguiente_id'),

            'slug' => strlen((string) $request->input('slug')) > 0
                ? Str::slug($request->input('slug'))
                : Str::slug($request->input('nombre')),

            'qualification_id' => request('qualification_id'),

            'orden' => request('orden'),

            'fecha_disponibilidad' => request('fecha_disponibilidad'),
            'fecha_entrega' => request('fecha_entrega'),
            'fecha_limite' => request('fecha_limite'),

            'fecha_comienzo' => request('fecha_comienzo'),
            'fecha_finalizacion' => request('fecha_finalizacion'),

            'destacada' => $request->has('destacada'),
            'divisor' => $request->has('divisor'),
            'tags' => request('tags'),

            'multiplicador' => request('multiplicador'),

            'siguiente_overriden' => $actividad->siguiente_id != request('siguiente_id'),

            'fecha_revision' => request('fecha_revision'),
        ]);

        return retornar();
    }

    public function destroy(Actividad $actividad)
    {
        DB::transaction(function () use ($actividad) {
            $curso_id = Unidad::find($actividad->unidad_id)?->curso_id;

            $tareas_activas = Tarea::where('actividad_id', $actividad->id)->whereNull('deleted_at')->get();

            foreach ($tareas_activas as $tarea) {
                if ($curso_id) {
                    Registro::create([
                        'user_id' => $tarea->user_id,
                        'tarea_id' => $tarea->id,
                        'timestamp' => Carbon::now(),
                        'estado' => 61,
                        'curso_id' => $curso_id,
                    ]);
                }
                $tarea->delete();
            }

            $actividad->delete();
        });

        return back();
    }

    public function actualizarEstado(Tarea $tarea, Request $request)
    {
        $usuario_actual = Auth::user();

        $override_allowed = $usuario_actual->hasAnyRole(['admin', 'profesor']);

        if ($tarea->user_id != $usuario_actual->id && !$override_allowed) {
            if ($tarea->actividad->hasEtiqueta('trabajo en equipo')) {
                // Solo un compañero de equipo real puede operar sobre la tarea de otro miembro
                $esDelEquipo = Tarea::where('actividad_id', $tarea->actividad_id)
                    ->where('user_id', $usuario_actual->id)
                    ->whereNull('deleted_at')
                    ->exists();
                if (!$esDelEquipo) {
                    abort(403);
                }
            } else {
                abort(403);
            }
        }

        $nuevoestado = (int) $request->input('nuevoestado');

        $estado_anterior = $tarea->estado;

        $actividad = $tarea->actividad;
        $usuario = $tarea->user;
        $curso = $actividad->unidad->curso;

        // Las transiciones que asignan puntuación (40, 41, 42, 64) solo las puede
        // ejecutar el docente/administrador: el alumno únicamente puede usar el
        // avance automático (42, 64) de una actividad con auto_avance.
        $asignaPuntuacion = in_array($nuevoestado, [40, 41, 42, 64]);
        $avanceAutomatico = in_array($nuevoestado, [42, 64]) && (bool) $actividad->auto_avance;
        if ($asignaPuntuacion && !$override_allowed && !$avanceAutomatico) {
            abort(403);
        }

        $registro = new Registro;
        $registro->user_id = $usuario->id;
        $registro->tarea_id = $tarea->id;
        $registro->timestamp = now();
        $registro->estado = $nuevoestado;
        $registro->curso_id = $usuario_actual->curso_actual()->id;

        switch ($nuevoestado) {
            case 10:
                if (!in_array($estado_anterior, [11]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = $nuevoestado;
                break;
            case 20:
                if (!in_array($estado_anterior, [10]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $actividad->fecha_comienzo = now();
                $actividad->save();

                $tarea->estado = $nuevoestado;
                break;
            case 21:
                if (!in_array($estado_anterior, [41]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = $nuevoestado;
                break;
            case 30:
                if (!in_array($estado_anterior, [20, 21]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = $nuevoestado;

                // Notificar que hay una actividad para corregir
                if (!$tarea->actividad->auto_avance) {
                    foreach ($tarea->actividad->unidad->curso->profesores as $profesor) {
                        if (!$curso->silence_notifications && !$profesor->isBlocked() && setting_usuario('notificacion_tarea_enviada', $profesor)) {
                            Mail::to($profesor)->queue(new TareaEnviada($tarea));
                        }
                    }
                }

                // If there are repositories, run JPlag on them
                if ($tarea->actividad->intellij_projects->where('open_with', '=', 'idea')->count() > 0) {
                    RunJPlag::dispatch($tarea);
                }

                $tarea->user->last_active = now();
                $tarea->user->save();

                $tarea->save();

                if (!$tarea->actividad->auto_avance) {
                    $this->mostrarSiguienteActividad($actividad, $tarea, $usuario);
                    $this->bloquearRepositorios($tarea, true);
                    $tarea->archiveFiles();
                }

                $actividad->fecha_finalizacion = now();
                $actividad->save();
                break;

                // Reiniciada (botón de reset, para cuando se confunden y envian sin querer)
            case 31:
                if (!in_array($estado_anterior, [30]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = 20;

                $this->bloquearRepositorios($tarea, false);

                $actividad->fecha_finalizacion = null;
                $actividad->save();
                break;

                // Reabierta (consume un intento y resta puntuación si no es una tarea de examen)
            case 32:
                if (!in_array($estado_anterior, [30]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = 20;

                $this->bloquearRepositorios($tarea, false);

                if (!$actividad->hasEtiqueta('examen')) {
                    if (is_null($tarea->puntuacion)) {
                        $tarea->puntuacion = $tarea->actividad->puntuacion - 5;
                    } else {
                        $tarea->decrement('puntuacion', 5);
                    }
                }

                $tarea->feedback .= '<p>=== ' . __('Reopened activity') . ' (v' . ($tarea->intentos + 1) . ')' . ' ===</p>';
                $tarea->increment('intentos');

                $registro->detalles = $tarea->feedback;

                $tarea->user->last_active = now();
                $tarea->user->save();

                $actividad->fecha_finalizacion = null;
                $actividad->save();
                break;

                // Revisada: ERROR
                /** @noinspection PhpMissingBreakStatementInspection */
            case 41:
                if (!in_array($estado_anterior, [30, 31]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $this->validarPuntuacion($request, $actividad);

                $dias = $actividad->unidad->curso->plazo_actividad ?? 7;
                if ($dias > 0) {
                    $actividad->ampliarPlazo($dias);
                }

                $this->bloquearRepositorios($tarea, false);

                $actividad->fecha_finalizacion = null;
                $actividad->save();

                // Revisada: OK
            case 40:
                if (!in_array($estado_anterior, [30, 31]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $this->validarPuntuacion($request, $actividad);

                $tarea->estado = $nuevoestado;

                $tarea->puntuacion = $request->input('puntuacion');
                $tarea->feedback = $request->input('feedback');
                if (config('app.debug') && empty($tarea->feedback)) {
                    if ($nuevoestado == 40) {
                        $tarea->feedback = 'Revisada: OK';
                    } else {
                        $tarea->feedback = 'Revisada: ERROR';
                    }
                }
                $tarea->increment('intentos');

                if ($nuevoestado == 40 && is_null($actividad->fecha_finalizacion)) {
                    $actividad->fecha_finalizacion = now();
                    $actividad->save();
                }

                $registro->detalles = $tarea->feedback;

                $tarea->user->last_active = now();
                $tarea->user->save();

                $tarea->archiveFiles();

                if (!$curso->silence_notifications && setting_usuario('notificacion_feedback_recibido', $tarea->user)) {
                    Mail::to($tarea->user)->queue(new FeedbackRecibido($tarea));
                }
                break;

                // Avance automático
            case 42:
                if (!in_array($estado_anterior, [30, 31]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = $nuevoestado;

                $tarea->feedback = __('Automatically completed task, not reviewed by any teacher.');
                $tarea->puntuacion = $actividad->puntuacion;

                $actividad->fecha_finalizacion = now();
                $actividad->save();
                break;
            case 50:
                if (!in_array($estado_anterior, [40, 41, 42]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = $nuevoestado;
                break;
            case 60:
            case 62:
                if (!in_array($estado_anterior, [40, 41, 42, 50]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = $nuevoestado;

                $this->archivarTarea($tarea, $actividad, $usuario);
                break;

                // Ampliar plazo
            case 63:
                // Solo los profesores/administradores pueden ampliar plazos,
                // salvo si la actividad ha caducado
                if (!$actividad->is_expired && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $dias = $request->input('ampliacion_plazo', 7);
                $maxDias = $override_allowed ? 365 : max(30, (int) ($actividad->unidad->curso->plazo_actividad ?? 7));
                if (!is_numeric($dias) || (int) $dias < 1 || (int) $dias > $maxDias) {
                    abort(400, __('Invalid task state.'));
                }
                if ($dias > 0) {
                    $actividad->ampliarPlazo($dias);
                }

                $this->bloquearRepositorios($tarea, false);

                if (!$curso->silence_notifications && setting_usuario('notificacion_actividad_asignada', $usuario)) {
                    Mail::to($usuario)->queue(new PlazoAmpliado($usuario->name, $actividad->nombre));
                }
                break;

                // Avance automático y archivada
            case 64:
                if (!in_array($estado_anterior, [20, 21]) && !$override_allowed) {
                    abort(400, __('Invalid task state.'));
                }

                $tarea->estado = $nuevoestado;

                $tarea->feedback = __('Automatically completed task, not reviewed by any teacher.');
                $tarea->puntuacion = $actividad->puntuacion;

                $actividad->fecha_finalizacion = now();
                $actividad->save();

                $this->archivarTarea($tarea, $actividad, $usuario);

                $actividad->fecha_finalizacion = now();
                $actividad->save();
                break;
            case 70:
                // Solo el docente puede marcar/desmarcar una actividad como final
                if (!$override_allowed) {
                    abort(403);
                }

                $tarea->estado = $nuevoestado;

                $actividad->final = !$actividad->final;
                $actividad->save();

                return back();
                break;
            case 71:
                // Solo el docente puede revertir la tarea
                if (!$override_allowed) {
                    abort(403);
                }

                $tarea->estado = $estado_anterior;

                $this->mostrarSiguienteActividad($actividad, $tarea, $usuario, true);
                break;
            default:
                abort(400, __('Invalid task state.'));
        }

        // Si es compartida, sincronizar el estado con los demás componentes del equipo
        if ($actividad->hasEtiqueta('trabajo en equipo')) {
            $compartidas = Tarea::where('actividad_id', $actividad->id)->get();
            foreach ($compartidas as $compartida) {
                $compartida->estado = $tarea->estado;
                $compartida->feedback = $tarea->feedback;
                $compartida->puntuacion = $tarea->puntuacion;
                $compartida->intentos = $tarea->intentos;
                $compartida->save();

                $compartida->user->last_active = now();
                $compartida->user->save();
                $compartida->user->clearCache();

                // Crear Registro para los demás miembros del equipo (el principal ya lo tiene)
                if ($compartida->user_id !== $tarea->user_id) {
                    Registro::create([
                        'user_id' => $compartida->user_id,
                        'tarea_id' => $compartida->id,
                        'timestamp' => now(),
                        'estado' => $tarea->estado,
                        'curso_id' => $usuario_actual->curso_actual()->id,
                    ]);
                }
            }
        }

        // El registro refleja el estado resultante de la tarea (p. ej. una
        // reapertura `31`/`32` termina en `20`), no el `nuevoestado` transitorio.
        $registro->estado = $tarea->estado;

        $tarea->save();

        $registro->save();

        if ($usuario_actual->hasRole('alumno')) {
            return redirect(route('users.home'));
        } elseif ($usuario_actual->hasRole('profesor')) {
            $filtro_alumnos = session('profesor_filtro_alumnos');

            // La cadena de revisión trabaja por niveles: primero los exámenes
            // (solo con filtro `E` activo) y, una vez agotados todos los
            // exámenes del curso, las tareas normales. En cada nivel se abre
            // primero la pendiente del propio alumno y, si con el filtro R no
            // le quedan, la del siguiente alumno con pendientes de ese nivel.
            $niveles = [false];

            if (session('profesor_filtro_actividades_examen') == 'E') {
                array_unshift($niveles, true);
            }

            foreach ($niveles as $examen) {
                $siguiente_para_corregir = $this->primeraActividadPendiente($usuario, $examen);

                if ($siguiente_para_corregir !== null) {
                    return $this->redirigirRevisar($usuario, $siguiente_para_corregir);
                }

                if ($filtro_alumnos == 'R') {
                    // No le quedan pendientes de este nivel: saltar al siguiente
                    // alumno con pendientes de ese nivel (orden del panel) para
                    // continuar encadenando la corrección sin volver al panel
                    $siguiente_alumno = app(ProfesorController::class)->siguienteAlumnoConPendientes($usuario, $examen);

                    if ($siguiente_alumno !== null) {
                        $siguiente_para_corregir = $this->primeraActividadPendiente($siguiente_alumno, $examen);

                        if ($siguiente_para_corregir !== null) {
                            return $this->redirigirRevisar($siguiente_alumno, $siguiente_para_corregir);
                        }
                    }
                }
            }

            if ($filtro_alumnos == 'ACT') {
                return redirect(route('profesor.index'));
            } else {
                return redirect(route('profesor.tareas', ['user' => $tarea->user->id]));
            }
        } else {
            return redirect(route('home'));
        }
    }

    /**
     * Primera actividad pendiente de revisión del alumno (enviada y sin
     * auto-avance) del tipo indicado: `true` = exámenes, `false` = normales.
     */
    private function primeraActividadPendiente(User $usuario, bool $examen)
    {
        return $examen
            ? $usuario->actividades_enviadas_noautoavance_examen()->first()
            : $usuario->actividades_enviadas_noautoavance_noexamen()->first();
    }

    /**
     * Redirigir al profesor a la pantalla de revisión de la actividad
     * (y su tarea) indicada.
     */
    private function redirigirRevisar(User $alumno, Actividad $actividad)
    {
        return redirect(route('profesor.revisar', [
            'user' => $alumno->id,
            'tarea' => $actividad->tarea->id,
        ]));
    }

    public function duplicar(Actividad $actividad)
    {
        $this->crear_duplicado($actividad);

        return back();
    }

    private function crear_duplicado(Actividad $actividad, $unidad_id = null)
    {
        $clon = $actividad->duplicate();

        if (!is_null($unidad_id)) {
            $unidad_destino = Unidad::findOrFail($unidad_id);
            $clon->unidad_id = $unidad_destino->id;
            $clon->save();

            $curso_origen = $actividad->unidad->curso;
            $curso_destino = $unidad_destino->curso;

            if ($curso_destino->id != $curso_origen->id) {
                $clon->duplicar_recursos($curso_destino);
            }
        }

        $clon->plantilla = $actividad->plantilla;
        $clon->siguiente = null;
        $clon->fecha_revision = null;

        if (is_null($unidad_id)) {
            $clon->nombre = $clon->nombre . ' (' . __('Copy') . ')';
            $clon->slug = Str::slug($clon->nombre);
        }

        $clon->save();
        $clon->orden = $clon->id;

        $clon->save();
    }

    private function mover(Actividad $actividad, $unidad_id = null)
    {
        if (!is_null($unidad_id)) {
            $unidad_destino = Unidad::findOrFail($unidad_id);

            $curso_origen = $actividad->unidad->curso;
            $curso_destino = $unidad_destino->curso;

            $actividad->unidad_id = $unidad_destino->id;
            $actividad->save();

            if ($curso_destino->id != $curso_origen->id) {
                $actividad->trasladar_recursos($curso_destino);
            }
        }
    }

    private function mover_multiple(Actividad $actividad, Actividad $destino)
    {
        $actividades = Actividad::cursoActual()->plantilla();

        if (session('profesor_unidad_id_disponibles')) {
            $actividades = $actividades->where('unidad_id', session('profesor_unidad_id_disponibles'));
        }

        if ($actividad->orden < $destino->orden) {
            // Mover hacia abajo en la tabla
            $actividades = $actividades->whereBetween('orden', [$actividad->orden, $destino->orden]);

            $actividades = $actividades->orderBy('orden')->get();

            $a1 = $actividades->first();
            for ($i = 0; $i < $actividades->count() - 1; $i++) {
                $a2 = $actividades->slice($i + 1, 1)->first();
                $this->reordenar($a1, $a2);
            }
        } elseif ($actividad->orden > $destino->orden) {
            // Mover hacia arriba en la tabla
            $actividades = $actividades->whereBetween('orden', [$destino->orden, $actividad->orden]);

            $actividades = $actividades->orderBy('orden')->get();

            $a1 = $actividades->first();
            for ($i = $actividades->count(); $i > 0; $i--) {
                $a2 = $actividades->slice($i - 1, 1)->first();
                $this->reordenar($a1, $a2);
            }
        }
    }

    public function duplicar_grupo(Request $request)
    {
        $this->validate($request, [
            'seleccionadas' => 'required',
            'action' => 'required',
        ]);

        // Al mover varias, habría que empezar por el final para que queden en orden

        switch (request('action')) {
            case 'duplicate':
                foreach ($request->input('seleccionadas') as $id) {
                    $actividad = Actividad::findOrFail($id);
                    $this->crear_duplicado($actividad, $request->input('unidad_id'));
                }
                break;
            case 'move':
                foreach ($request->input('seleccionadas') as $id) {
                    $actividad = Actividad::findOrFail($id);
                    $this->mover($actividad, $request->input('unidad_id'));
                }
                break;
            case 'mark_reviewed':
                foreach ($request->input('seleccionadas') as $id) {
                    $actividad = Actividad::findOrFail($id);
                    $actividad->fecha_revision = now();
                    $actividad->save();
                }
                break;
            case 'mark_not_reviewed':
                foreach ($request->input('seleccionadas') as $id) {
                    $actividad = Actividad::findOrFail($id);
                    $actividad->fecha_revision = null;
                    $actividad->save();
                }
                break;
            default:
                $accion = explode('_', (string) request('action'))[0];
                $id_destino = explode('_', (string) request('action'))[1];
                if ($accion == 'mm' && is_numeric($id_destino)) {
                    $destino = Actividad::findOrFail($id_destino);

                    $bajar = Actividad::whereIn('id', request('seleccionadas'))->where('orden', '<', $destino->orden)->get()->pluck('id')->toArray();
                    foreach ($bajar as $id) {
                        $actividad = Actividad::findOrFail($id);
                        $this->mover_multiple($actividad, $destino);
                    }

                    $subir = Actividad::whereIn('id', request('seleccionadas'))->where('orden', '>', $destino->orden)->orderBy('orden', 'desc')->get()->pluck('id')->toArray();
                    foreach ($subir as $id) {
                        $actividad = Actividad::findOrFail($id);
                        $this->mover_multiple($actividad, $destino);
                    }
                }
                break;
        }

        return back();
    }

    private function mostrarSiguienteActividad(Actividad $actividad, Tarea $tarea, User $usuario, bool $sin_limite = false)
    {
        // Calcular el límite máximo de actividades: Usuario -> Curso -> 1000
        $max_simultaneas = $usuario->max_simultaneas ?? $usuario->curso_actual()->max_simultaneas ?? 1000;
        $limite_alcanzado = $usuario->actividades_enviadas_noautoavance()->tag('base')->count() >= $max_simultaneas;
        $hay_siguiente = !is_null($actividad->siguiente) && $actividad->siguiente->plantilla;
        $hay_selectores = $actividad->selectors()->count() > 0;

        // Pasar a la siguiente si no es final y no hay otra activa
        if (($hay_siguiente || $hay_selectores) && (!$limite_alcanzado || $sin_limite)) {

            $siguiente_id = null;

            // Calcular el resultado de los selectores
            if ($hay_selectores) {
                foreach ($actividad->selectors()->get() as $selector) {
                    $resultado = $selector->calcularResultado($actividad, $tarea);

                    if (!is_null($resultado)) {
                        $siguiente_id = $resultado;
                    }
                }
            }

            $clon = null;

            // Si hay siguiente y el selector no ha conseguido nada
            if ($hay_siguiente && is_null($siguiente_id)) {
                $plantilla = Actividad::find($actividad->plantilla_id);

                // Si la plantilla original difiere en `siguiente` o la instancia
                // lo ha sobrescripto, clonar la siguiente plantilla; si no, la propia
                if ($plantilla->siguiente_id != $actividad->siguiente_id || $actividad->siguiente_overriden) {
                    $clon = $this->clonarActividad($plantilla->siguiente);
                } else {
                    $clon = $this->clonarActividad($actividad->siguiente);
                }
            } elseif (!is_null($siguiente_id)) {
                $siguiente = Actividad::find($siguiente_id);
                $clon = $this->clonarActividad($siguiente);
            }

            if ($clon != null) {

                $clon->establecerFechaEntrega();

                $clon->save();
                $clon->orden = $clon->id;
                $clon->save();

                $actividad->siguiente_id = null;
                $actividad->save();

                // Dejar pendiente el borrado de caché para cuando llegue la fecha
                CacheClear::create(['fecha' => $clon->fecha_disponibilidad, 'user_id' => $usuario->id]);
                CacheClear::create(['fecha' => $clon->fecha_entrega, 'user_id' => $usuario->id]);
                CacheClear::create(['fecha' => $clon->fecha_limite, 'user_id' => $usuario->id]);

                if (!$actividad->final) {
                    // Pendiente de aceptar
                    $usuario->actividades()->attach($clon, ['estado' => 10]);
                    $usuario->clearCache();

                    // Notificar
                    if (!$actividad->unidad->curso->silence_notifications && setting_usuario('notificacion_actividad_asignada', $usuario)) {
                        $asignada = '- ' . $clon->unidad->nombre . ' - ' . $clon->nombre . ".\n";
                        Mail::to($usuario)->queue(new ActividadAsignada($usuario->name, $asignada));
                    }
                } else {
                    // Oculta
                    $usuario->actividades()->attach($clon, ['estado' => 11]);
                    $usuario->clearCache();
                }

                // Registrar la nueva tarea
                $nueva_tarea = Tarea::where('user_id', $usuario->id)->where('actividad_id', $clon->id)->first();

                Registro::create([
                    'user_id' => $usuario->id,
                    'tarea_id' => $nueva_tarea->id,
                    'estado' => !$actividad->final ? 10 : 11,
                    'timestamp' => now(),
                    'curso_id' => Auth::user()->curso_actual()->id,
                ]);
            }
        }
    }

    public function reordenar(Actividad $a1, Actividad $a2)
    {
        $temp = $a1->orden;
        $a1->orden = $a2->orden;
        $a2->orden = $temp;

        $a1->save();
        $a2->save();

        return back();
    }

    public function reordenar_recursos(Request $request, Actividad $actividad)
    {
        $recursos = $actividad->recursos->keyBy('pivot.orden');

        $a1 = $recursos->get(request('a1'));
        $a2 = $recursos->get(request('a2'));

        $temp = $a1->pivot->orden;
        $a1->pivot->orden = $a2->pivot->orden;
        $a2->pivot->orden = $temp;

        // Use the relation of each resource's own type (updateExistingPivot on the relation
        // triggers the model-cache invalidation). Hardcoding youtube_videos() left every
        // non-video resource (MarkdownText, Rubric, FileResource, ...) untouched.
        $relacion1 = Str::plural(Str::snake(class_basename($a1)));
        $relacion2 = Str::plural(Str::snake(class_basename($a2)));

        $actividad->{$relacion1}()->updateExistingPivot($a1->id, ['orden' => $a1->pivot->orden]);
        $actividad->{$relacion2}()->updateExistingPivot($a2->id, ['orden' => $a2->pivot->orden]);

        return back();
    }

    private function bloquearRepositorios(Tarea $tarea, bool $solo_lectura)
    {
        foreach ($tarea->actividad->intellij_projects as $intellij_project) {

            if ($solo_lectura) {
                $intellij_project->archive();
            } else {
                $intellij_project->unarchive();
            }
        }
    }

    private function validarPuntuacion(Request $request, Actividad $actividad)
    {
        $puntuacion = $request->input('puntuacion');

        if (is_null($puntuacion) || $puntuacion === '') {
            return;
        }

        $maximo = is_null($actividad->puntuacion) ? null : (float) $actividad->puntuacion;

        if (!is_numeric($puntuacion) || (float) $puntuacion < 0
            || (!is_null($maximo) && (float) $puntuacion > $maximo)) {
            abort(400, __('Invalid score.'));
        }
    }

    public function archivarTarea(Tarea $tarea, Actividad $actividad, User $usuario): void
    {
        $tarea->save();
        $this->bloquearRepositorios($tarea, true);
        $tarea->archiveFiles();
        $this->mostrarSiguienteActividad($actividad, $tarea, $usuario);
    }

    public function obtenerPlantillas(): mixed
    {
        if (session('profesor_unidad_id_disponibles')) {
            $actividades = Actividad::cursoActual()->plantilla()->where('unidad_id', session('profesor_unidad_id_disponibles'))->orderBy('orden')->orderBy('id');
        } else {
            $actividades = Actividad::cursoActual()->plantilla()->orderBy('orden')->orderBy('id');
        }

        if (session('profesor_filtro_actividades_etiquetas')) {
            $actividades = $actividades->tags(session('tags_actividades'));
        }

        if (session('profesor_actividades_no_paginar') == 'S') {
            $actividades = $this->paginate_ultima($actividades, 1000000);
        } else {
            $actividades = $this->paginate_ultima($actividades, config('ikasgela.pagination_medium'));
        }

        return $actividades;
    }

    public function recurso_modificar_columnas(Request $request, Actividad $actividad)
    {
        $this->validate($request, [
            'recurso' => 'required',
            'accion' => 'required|in:sumar,restar',
        ]);

        $recursos = $actividad->recursos->keyBy('pivot.orden');

        $recurso = $recursos->get(request('recurso'));

        $columnas = $recurso->pivot->columnas;

        switch (request('accion')) {
            case 'sumar':
                if ($columnas < 12) {
                    $columnas += 1;
                }
                break;
            case 'restar':
                if ($columnas > 1) {
                    $columnas -= 1;
                }
                break;
        }

        // updateExistingPivot dispara pivotUpdated para invalidar la caché de modelo
        $relacion = Str::plural(Str::snake(class_basename($recurso)));
        $actividad->{$relacion}()->updateExistingPivot($recurso->id, ['columnas' => $columnas]);

        return back();
    }

    public function clonarActividad(Actividad $siguiente)
    {
        $clon = $siguiente->duplicate();
        $clon->duplicar_recursos_consumibles();
        $clon->plantilla_id = $siguiente->id;

        return $clon;
    }

    public function ampliar_plazo_todas(Curso $curso)
    {
        foreach ($curso->alumnos_activos() as $alumno) {
            foreach ($alumno->actividades_caducadas()->get() as $actividad) {
                $dias = $curso->plazo_actividad ?? 7;
                if ($dias > 0) {
                    $actividad->ampliarPlazo($dias);
                }
                $this->bloquearRepositorios($actividad->tarea, false);
                if (!$curso->silence_notifications && setting_usuario('notificacion_actividad_asignada', $alumno)) {
                    Mail::to($alumno)->queue(new PlazoAmpliado($alumno->name, $actividad->nombre));
                }
            }
        }

        return back();
    }

    public function revisar(Actividad $actividad)
    {
        if (is_null($actividad->fecha_revision)) {
            $actividad->fecha_revision = now();
        } else {
            $actividad->fecha_revision = null;
        }

        $actividad->save();

        return back();
    }

    public function toggle_destacada(Actividad $actividad)
    {
        $actividad->destacada = !$actividad->destacada;
        $actividad->save();

        return back();
    }

    public function toggle_divisor(Actividad $actividad)
    {
        $actividad->divisor = !$actividad->divisor;
        $actividad->save();

        return back();
    }
}

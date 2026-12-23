<?php

namespace App\Traits;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\Tarea;
use Illuminate\Http\Request;

trait InformeActividadesCurso
{
    /**
     * Informe «por actividad y alumno» del curso actual:
     * filas = plantillas agrupadas por unidad; columnas = alumnos.
     * Cada celda muestra el estado y la puntuación de la tarea del alumno
     * en esa actividad (vacío si no tiene tarea o no se ha creado la instancia).
     */
    public function datosInforme(Request $request, $exportar = false)
    {
        $curso = Curso::find(setting_usuario('curso_actual'));

        if (is_null($curso)) {
            return compact(['curso', 'alumnos', 'unidades', 'plantillas', 'tareas_mapa']);
        }

        $alumnos = $curso->users()->rolAlumno()->noBloqueado()->orderBy('surname')->orderBy('name')->get();

        $unidades = $curso->unidades()->orderBy('orden')->get();

        $plantillas = Actividad::cursoActual()->plantilla()->orderBy('orden')->orderBy('id')->get();

        $plantilla_ids = $plantillas->pluck('id')->toArray();

        $alumnos_ids = $alumnos->pluck('id')->toArray();

        // Tareas de estos alumnos sobre instancias de estas plantillas
        $tareas = Tarea::whereIn('user_id', $alumnos_ids)
            ->whereHas('actividad', function ($q) use ($plantilla_ids) {
                $q->whereIn('plantilla_id', $plantilla_ids);
            })
            ->with('actividad')
            ->get();

        // Mapa [plantilla_id][user_id] => tarea
        $tareas_mapa = [];
        foreach ($tareas as $tarea) {
            $plantilla_id = $tarea->actividad?->plantilla_id;
            if (is_null($plantilla_id)) {
                continue;
            }
            $tareas_mapa[$plantilla_id][$tarea->user_id] = $tarea;
        }

        return compact(['curso', 'alumnos', 'unidades', 'plantillas', 'tareas_mapa']);
    }
}

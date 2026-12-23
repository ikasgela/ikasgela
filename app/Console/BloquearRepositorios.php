<?php

namespace App\Console;

use App\Models\Tarea;
use Illuminate\Support\Facades\Log;

class BloquearRepositorios
{
    /**
     * Archiva en Gitea los forks de las actividades caducadas (R-TL-20):
     * fecha_limite <= ahora y la tarea no enviada/archivada/revisada
     * (estado ∉ {30, 40, 60, 61, 64}), sin auto_avance.
     */
    public function __invoke()
    {
        $tareas = Tarea::whereNull('deleted_at')
            ->whereNotIn('estado', [30, 40, 60, 61, 64])
            ->whereHas('actividad', function ($query) {
                $query->where('plantilla', false)
                    ->where('fecha_limite', '<=', now())
                    ->where('auto_avance', false);
            })
            ->with('actividad.intellij_projects')
            ->get();

        $total = 0;
        $archivados = 0;
        $proyectos = [];

        foreach ($tareas as $tarea) {
            foreach ($tarea->actividad->intellij_projects as $intellij_project) {
                $key = $intellij_project->id;
                if (isset($proyectos[$key])) {
                    continue;
                }
                $proyectos[$key] = true;

                if ($intellij_project->isForked() && !$intellij_project->isArchivado()) {
                    $intellij_project->archive();
                    $archivados += 1;
                }
                $total += 1;
            }
        }

        Log::info('Repositorios archivados.', [
            'total' => $total,
            'archivados' => $archivados,
        ]);
    }
}

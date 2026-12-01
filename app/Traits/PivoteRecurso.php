<?php

namespace App\Traits;

use App\Models\Actividad;

/**
 * Obtiene el "pivote" (modelo pivot) de un recurso asociado a una actividad reutilizando
 * la relación ya cargada en la actividad cuando existe, evitando una consulta extra por
 * recurso (pivote() en cada modelo de recurso).
 *
 * Si el recurso no está asociado a la actividad, la lectura falla con la misma excepción
 * de lectura de propiedad en null que la implementación original (comportamiento heredado).
 */
trait PivoteRecurso
{
    /**
     * Devuelve el pivot del recurso en la relación indicada.
     *
     * Si la relación ya está cargada en el modelo `actividad` (p. ej. tras un eager load
     * de los recursos), no hace ninguna consulta.
     */
    protected function pivoteDe(Actividad $actividad, string $relation)
    {
        $actividad->loadMissing($relation);

        return $actividad->{$relation}->firstWhere('id', $this->id)->pivot;
    }
}

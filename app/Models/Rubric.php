<?php

namespace App\Models;

use App\Traits\PivoteRecurso;
use Bkwld\Cloner\Cloneable;
use GeneaLabs\LaravelModelCaching\Traits\Cachable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;


/**
 * @mixin IdeHelperRubric
 */
class Rubric extends Model
{
    use HasFactory;
    use PivoteRecurso;
    use Cloneable;
    use Cachable;

    protected $cloneable_relations = ['criteria_groups'];
    protected $clone_exempt_attributes = ['plantilla', 'completada'];

    protected $fillable = [
        'titulo', 'descripcion', 'plantilla', 'completada',
        'curso_id',
        'titulo_visible', 'descripcion_visible',
        '__import_id',
    ];

    public function criteria_groups()
    {
        // `id` como desempate: orden determinista incluso con `orden` empatados
        // (restos de la remapa COMB→v7, ADR-005)
        return $this->hasMany(CriteriaGroup::class)
            ->orderBy('orden')
            ->orderBy('id');
    }

    public function actividades()
    {
        return $this
            ->belongsToMany(Actividad::class)
            ->withTimestamps();
    }

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    #[Scope]
    protected function plantilla($query)
    {
        return $query->where('plantilla', true);
    }

    public function pivote(Actividad $actividad)
    {
        return $this->pivoteDe($actividad, 'rubrics');
    }

    public function duplicar(?Curso $curso_destino)
    {
        $clon = $this->duplicate();
        if (is_null($curso_destino)) {
            $clon->titulo = $clon->titulo . " (" . __("Copy") . ')';
        } else {
            $clon->curso_id = $curso_destino->id;
        }
        $clon->plantilla = $this->getRawOriginal('plantilla');
        $clon->save();

        foreach ($clon->criteria_groups()->orderBy('orden')->get() as $cg) {
            $cg->orden = Str::uuid7();
            $cg->save();
            foreach ($cg->criterias()->orderBy('orden')->get() as $criteria) {
                $criteria->orden = Str::uuid7();
                $criteria->save();
            }
        }

        return $clon;
    }
}

<?php

namespace App\Models;

use App\Traits\Etiquetas;
use Cmgmyr\Messenger\Traits\Messagable;
use GeneaLabs\LaravelModelCaching\Traits\Cachable;
use GeneaLabs\LaravelModelCaching\Traits\CachedPivotOperations;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Lab404\Impersonate\Models\Impersonate;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @mixin IdeHelperUser
 */
class User extends Authenticatable implements MustVerifyEmail, HasLocalePreference
{
    use HasFactory;
    use Notifiable;
    use LogsActivity;
    use Messagable;
    use Etiquetas;
    use Impersonate;
    use Cachable;
    use CachedPivotOperations;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'surname', 'email', 'password', 'username', 'tutorial', 'last_active',
        'blocked_date', 'max_simultaneas', 'tags', 'baja_ansiedad', 'identifier',
        'gravatar_email',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    public $appends = ['last_active_time'];

    public function getFullNameAttribute()
    {
        return $this->name . ' ' . $this->surname;
    }

    public function avatar_url($width = 64)
    {
        $email = $this->email;

        if (isset($this->gravatar_email) && $this->gravatar_email !== '') {
            $email = $this->gravatar_email;
        }

        // MD5 es requerido por la API de Gravatar (no se usa para seguridad)
        $hash = md5(strtolower(trim($email)));
        return "https://www.gravatar.com/avatar/$hash?s=$width&d=identicon";
    }

    public static function generar_username($email)
    {
        if (strlen((string)$email) > 40) {
            $usuario_dominio = array_map('trim', explode('@', (string)$email));

            $dominio = $usuario_dominio[1];
            $longitud_dominio = strlen($dominio);
            $usuario = $usuario_dominio[0];

            $email = substr($usuario, 0, 39 - $longitud_dominio) . '.' . $dominio;

            // Si en el username resultante hay dos puntos seguidos, se produce un error de Gitea
            $email = str_replace('..', '.', $email);
        }

        return strtolower(str_replace('@', '.', $email));
    }

    public function actividades()
    {
        // Modificar tambien los campos en \App\Models\Tarea::$fillable
        return $this->belongsToMany(Actividad::class, 'tareas')
            ->cursoActual()
            ->using(Tarea::class)
            ->as('tarea')
            ->withPivot([
                'id',
                'estado',
                'feedback',
                'puntuacion',
                'intentos'
            ])
            ->wherePivotNull('deleted_at');
    }

    public function roles()
    {
        return $this
            ->belongsToMany(Role::class)
            ->withTimestamps();
    }

    public function user_export()
    {
        return $this->hasOne(UserExport::class);
    }

    public function authorizeRoles($roles)
    {
        if ($this->hasAnyRole($roles)) {
            return true;
        }
        abort(401, 'Esta acción no está autorizada.');
    }

    public function hasAnyRole($roles)
    {
        if (is_array($roles)) {
            foreach ($roles as $role) {
                if ($this->hasRole($role)) {
                    return true;
                }
            }
        } else {
            if ($this->hasRole($roles)) {
                return true;
            }
        }
        return false;
    }

    public function hasRole($role)
    {
        $key = 'roles_' . $this->id;

        $cached_roles = Cache::remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->roles()->get());

        return $cached_roles->contains('name', $role);
    }

    public function actividades_nuevas()
    {
        return $this->actividades()
            ->wherePivot('estado', 10);
    }

    public function num_actividades_nuevas(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_nuevas_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_nuevas()->count());
    }

    public function actividades_ocultas()
    {
        return $this->actividades()
            ->wherePivot('estado', 11);
    }

    public function num_actividades_ocultas(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_ocultas_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_ocultas()->count());
    }

    public function actividades_aceptadas()
    {
        return $this->actividades()
            ->wherePivotIn('estado', [20, 21]);
    }

    public function num_actividades_aceptadas(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_aceptadas_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_aceptadas()->count());
    }

    public function actividades_caducadas()
    {
        return $this->actividades()
            ->caducada()
            ->where('auto_avance', false)
            ->wherePivotNotIn('estado', [30, 40, 60, 61, 64]);
    }

    public function num_actividades_caducadas(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_caducadas_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_caducadas()->count());
    }

    public function actividades_en_curso()
    {
        return $this->actividades()
            ->where(function ($query) {
                $query
                    ->estados([10, 20, 21, 40, 41, 42]);
            });
    }

    public function num_actividades_en_curso(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_en_curso_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_en_curso()->count());
    }

    public function actividades_en_curso_autoavance()
    {
        return $this->actividades_en_curso()
            ->orWhere(function ($query) {
                $query
                    ->estados([30])
                    ->autoAvance();
            });
    }

    public function num_actividades_en_curso_autoavance(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_en_curso_autoavance_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_en_curso_autoavance()->count());
    }

    public function actividades_enviadas()
    {
        return $this->actividades()
            ->wherePivotIn('estado', [30]);
    }

    public function actividades_enviadas_noautoavance()
    {
        return $this->actividades()
            ->wherePivotIn('estado', [30])
            ->where('auto_avance', false);
    }

    public function num_actividades_enviadas_noautoavance(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_enviadas_noautoavance_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_enviadas_noautoavance()->count());
    }

    public function actividades_enviadas_noautoavance_noexamen()
    {
        return $this->actividades()
            ->wherePivotIn('estado', [30])
            ->where('auto_avance', false)
            ->tag('examen', false);
    }

    public function num_actividades_enviadas_noautoavance_noexamen(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_enviadas_noautoavance_noexamen_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_enviadas_noautoavance_noexamen()->count());
    }

    public function actividades_enviadas_noautoavance_examen()
    {
        return $this->actividades()
            ->wherePivotIn('estado', [30])
            ->where('auto_avance', false)
            ->tag('examen', true);
    }

    public function num_actividades_enviadas_noautoavance_examen(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_enviadas_noautoavance_examen_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_enviadas_noautoavance_examen()->count());
    }

    public function actividades_revisadas()
    {
        return $this->actividades()
            ->where('auto_avance', false)
            ->wherePivotIn('estado', [40, 41]);
    }

    public function num_actividades_revisadas(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_revisadas_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_revisadas()->count());
    }

    public function actividades_archivadas()
    {
        return $this->actividades()
            ->wherePivotIn('estado', [60, 62, 64]);
    }

    public function num_actividades_archivadas(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_archivadas_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_archivadas()->count());
    }

    public function actividades_completadas(?Milestone $milestone = null)
    {
        $completadas = $this->actividades()
            ->wherePivotIn('estado', [40, 60, 64]);

        if ($milestone == null) {
            return $completadas;
        }

        // Ventana de conteo (R-EVAL-6): [start_date ?? curso.fecha_inicio, date ?? ahora]
        $inicio = $milestone->start_date ?? $milestone->curso?->fecha_inicio;
        $fin = $milestone->date ?? now();

        if (is_null($inicio)) {
            // Sin extremo inferior no cuenta ninguna (misma semántica que el BETWEEN con null)
            return $completadas->whereRaw('1 = 0');
        }

        return $completadas->whereBetween('actividades.fecha_finalizacion', [$inicio, $fin]);
    }

    public function num_actividades_completadas(?Curso $curso = null, ?Milestone $milestone = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_completadas_' . $curso_id . $milestone->cache_key;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_completadas($milestone)->count());
    }

    public function actividades_sin_completar()
    {
        return $this->actividades()
            ->wherePivotNotIn('estado', [40, 60, 61, 64])
            ->tag('base');
    }

    public function num_actividades_sin_completar(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_sin_completar_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_sin_completar()->count());
    }

    public function actividades_asignadas()
    {
        return $this->actividades()
            ->enPlazo()
            ->wherePivotIn('estado', [10, 20, 21, 30, 40, 41, 42]);
    }

    public function actividades_examen()
    {
        return $this->actividades()
            ->tag('examen');
    }

    public function teams()
    {
        return $this
            ->belongsToMany(Team::class)
            ->withTimestamps();
    }

    public function cursos()
    {
        return $this
            ->belongsToMany(Curso::class)
            ->withPivot('nota')
            ->withTimestamps();
    }

    public function milestones()
    {
        return $this
            ->belongsToMany(Milestone::class)
            ->withPivot('nota');
    }

    public function registros()
    {
        return $this->hasMany(Registro::class);
    }

    public function organizations()
    {
        return $this
            ->belongsToMany(Organization::class)
            ->withTimestamps();
    }

    public function isVerified()
    {
        return $this->email_verified_at != null;
    }

    public function isBlocked()
    {
        return $this->blocked_date != null;
    }

    #[Scope]
    protected function organizacionActual($query)
    {
        return $query->whereHas('organizations', function ($query) {
            $query->where('organizations.id', setting_usuario('_organization_id'));
        });
    }

    #[Scope]
    protected function cursoActual($query)
    {
        return $query->whereHas('cursos', function ($query) {
            $query->where('cursos.id', setting_usuario('curso_actual'));
        });
    }

    #[Scope]
    protected function rolAdmin($query)
    {
        return $query->whereHas('roles', function ($query) {
            $query->where('name', 'admin');
        });
    }

    #[Scope]
    protected function rolAlumno($query)
    {
        return $query->whereHas('roles', function ($query) {
            $query->where('name', 'alumno');
        });
    }

    #[Scope]
    protected function rolProfesor($query)
    {
        return $query->whereHas('roles', function ($query) {
            $query->where('name', 'profesor');
        });
    }

    #[Scope]
    protected function noBloqueado($query)
    {
        return $query->where('blocked_date', null);
    }

    public function files()
    {
        return $this->morphMany(File::class, 'uploadable');
    }

    public function getLastActiveTimeAttribute()
    {
        return $this->last_active ? $this->last_active->diffForHumans() : __('Never');
    }

    public function curso_actual()
    {
        return once(fn() => Curso::find(setting_usuario('curso_actual')));
    }

    public function organizacion_actual()
    {
        return once(fn() => Organization::find(setting_usuario('_organization_id')));
    }

    public function num_archivadas($etiqueta, $unidad)
    {
        $total = 0;

        foreach ($this->actividades_archivadas()->where('unidad_id', $unidad)->get() as $actividad) {
            if ($actividad->hasEtiqueta($etiqueta))
                $total += 1;
        }

        return $total;
    }

    public function num_completadas($etiquetas, $unidad = null, ?Milestone $milestone = null)
    {
        if (!is_array($etiquetas)) {
            $etiquetas = array_filter(array_map('trim', explode(',', (string) $etiquetas)));
        }
        $etiquetas = $etiquetas ?: ['base'];

        $curso_id = $this->curso_actual()?->id ?? 0;
        $key = 'num_completadas_' . implode('|', $etiquetas) . '_' . ($unidad ?? 'null') . '_' . ($milestone?->cache_key ?? 'null') . '_' . $curso_id;

        return Cache::tags('user_' . $this->id)->remember($key, config('ikasgela.eloquent_cache_time'), function () use ($etiquetas, $unidad, $milestone) {
            $total = 0;

            $query = $this->actividades_completadas($milestone);

            if (!is_null($unidad))
                $query = $query->where('unidad_id', $unidad);

            foreach ($query->get() as $actividad) {
                if ($actividad->hasCualquierEtiqueta($etiquetas))
                    $total += 1;
            }

            return $total;
        });
    }

    public function getNumCompletadasBaseAttribute()
    {
        return $this->num_completadas('base');
    }

    public function canImpersonate()
    {
        return $this->hasRole('admin');
    }

    public function canBeImpersonated()
    {
        return !$this->hasRole('admin') && !$this->isBlocked() && $this->hasVerifiedEmail();
    }

    public function newThreadsCount($curso = null)
    {
        if (is_null($curso))
            return Hilo::forUserWithNewMessages($this->id)->cursoActual()->count();
        else
            return Hilo::forUserWithNewMessages($this->id)->where('curso_id', $curso->id)->count();
    }

    public function num_actividades_asignadas_total(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_asignadas_total_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_en_curso_autoavance()->enPlazoOrCorregida()->tag('extra', false)->count() ?: 0);
    }

    public function siguiente_actividad(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'siguiente_actividad_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_asignadas()->orderBy('id', 'desc')->first());
    }

    public function actividades_en_curso_examen()
    {
        return $this->actividades_en_curso_autoavance()->enPlazoOrCorregida()->tag('examen');
    }

    public function num_actividades_en_curso_examen(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_en_curso_examen_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_en_curso_examen()->count());
    }

    public function puntuacion_actividades_en_curso_examen(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'puntuacion_actividades_en_curso_examen' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), function () {
                $total = 0;
                foreach ($this->actividades()->enPlazoOrCorregida()->tag('examen')->get() as $actividad) {
                    $total += $actividad->puntos();
                }
                return $total;
            });
    }

    public function actividades_en_curso_seb()
    {
        return $this->actividades_en_curso_autoavance()->enPlazoOrCorregida()->tag('seb');
    }

    public function num_actividades_en_curso_seb(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_en_curso_seb_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_en_curso_seb()->count());
    }

    public function actividades_enviadas_seb()
    {
        return $this->actividades_enviadas()->enPlazoOrCorregida()->tag('seb');
    }

    public function num_actividades_enviadas_seb(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_enviadas_seb_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_enviadas_seb()->count());
    }

    public function actividades_en_curso_no_extra_examen()
    {
        return $this->actividades_en_curso_autoavance()->tag('extra', false)->tag('examen', false);
    }

    public function num_actividades_en_curso_no_extra_examen(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_en_curso_no_extra_examen_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_en_curso_no_extra_examen()->count());
    }

    public function actividades_en_curso_extra()
    {
        return $this->actividades_en_curso_autoavance()->tag('extra');
    }

    public function num_actividades_en_curso_extra(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_en_curso_extra_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_en_curso_extra()->count());
    }

    public function actividades_en_curso_enviadas()
    {
        return $this->actividades_enviadas_noautoavance();
    }

    public function num_actividades_en_curso_enviadas(?Curso $curso = null)
    {
        $curso_id = $curso?->id ?? $this->curso_actual()->id ?? 0;

        $key = 'num_actividades_en_curso_enviadas_' . $curso_id;

        return Cache::tags('user_' . $this->id)
            ->remember($key, config('ikasgela.eloquent_cache_time'), fn() => $this->actividades_en_curso_enviadas()->count());
    }

    public function calcular_calificaciones($media_actividades_grupo, ?Milestone $milestone = null, ?Curso $curso = null): ResultadoCalificaciones
    {
        $curso = $curso ?? $this->curso_actual();

        $curso_id = $curso?->id ?? 0;

        // La clave de caché incluye la referencia del grupo (media/mediana) para
        // que un cambio en el grupo no devuelva un resultado calculado con otra
        // referencia (la media no forma parte de los demás operandos de la key).
        $ajuste = $milestone?->ajuste_proporcional_nota ?: $curso?->ajuste_proporcional_nota;

        $key = 'calificaciones_' . $curso_id . $milestone?->cache_key
            . (in_array($ajuste, ['media', 'mediana'], true) ? '_' . $media_actividades_grupo : '');

        return Cache::tags('user_' . $this->id)->remember($key, config('ikasgela.eloquent_cache_time'), function () use ($media_actividades_grupo, $milestone, $curso) {

            // Eager-load todas las relaciones necesarias en una sola query
            $actividades_completadas = $this->actividades_completadas($milestone)
                ->with(['qualification.skills', 'unidad.qualification.skills'])
                ->get();

            $unidades = $curso?->unidades()
                ->whereVisible(true)
                ->orderBy('orden')
                ->with(['actividades' => fn($q) => $q->where('plantilla', true)])
                ->get() ?? new Collection();

            // Pre-calcular número de actividades plantilla base por unidad en memoria
            $num_actividades_base_por_unidad = $unidades->mapWithKeys(
                fn($u) => [$u->id => $u->actividades->filter(fn($a) => $a->hasEtiqueta('base'))->count()]
            );

            // Pre-indexar actividades completadas por unidad para evitar N bucles
            $actividades_por_unidad = $actividades_completadas->groupBy('unidad_id');

            // Pre-calcular num_completadas por unidad en memoria (evita N queries en los bucles)
            $completadas_base_por_unidad = $actividades_completadas
                ->filter(fn($a) => $a->hasEtiqueta('base'))
                ->groupBy('unidad_id')
                ->map(fn($g) => $g->count());

            $completadas_examen_por_unidad = $actividades_completadas
                ->filter(fn($a) => $a->hasEtiqueta('examen'))
                ->groupBy('unidad_id')
                ->map(fn($g) => $g->count());

            // Total de actividades obligatorias completadas según las etiquetas del
            // milestone (por defecto 'base') — para el ajuste proporcional
            $etiquetas_obligatorias = $milestone?->etiquetas_obligatorias ?? ['base'];

            $total_completadas = $actividades_completadas
                ->filter(fn($a) => $a->hasCualquierEtiqueta($etiquetas_obligatorias))
                ->count();

            $r = new ResultadoCalificaciones();

            $this->calcularCompetencias($r, $curso, $milestone, $actividades_completadas);
            $this->verificarMinimoCompetencias($r, $curso);
            $this->calcularActividadesObligatorias($r, $curso, $unidades, $completadas_base_por_unidad, $num_actividades_base_por_unidad);
            $nota = $this->calcularNotaPonderada($r, $curso, $milestone, $media_actividades_grupo, $total_completadas);
            $this->calcularResultadosUnidades($r, $unidades, $actividades_por_unidad);
            $this->calcularPruebasEvaluacion($r, $unidades, $completadas_examen_por_unidad, $curso);

            $r->evaluacion_continua_superada = ($r->actividades_obligatorias_superadas || $r->num_actividades_obligatorias == 0 || $curso->minimo_entregadas == 0)
                && (!$curso?->examenes_obligatorios || $r->pruebas_evaluacion || $r->num_pruebas_evaluacion == 0)
                && $r->competencias_50_porciento && $nota >= 5;

            $this->calcularExamenesFinales($r, $unidades, $completadas_examen_por_unidad, $curso, $nota);
            $this->aplicarNotaManual($r, $curso, $milestone, $nota);

            $r->nota_numerica = $nota;

            return $r;
        });
    }

    /**
     * Inicializa y calcula los resultados por competencias (skills) a partir de las actividades completadas.
     *
     * La cualificación base del cálculo es la del milestone si la tiene (R-EVAL-20,
     * evaluación parcial); si no, la del curso (comportamiento histórico).
     */
    private function calcularCompetencias(ResultadoCalificaciones $r, ?Curso $curso, ?Milestone $milestone, Collection $actividades): void
    {
        $r->skills_curso = [];
        $r->resultados = [];
        $r->hayExamenes = false;

        // La relación puede estar obsoleta en un modelo reutilizado (p. ej. un
        // proceso que cambió la FK tras un cálculo anterior): forzar la lectura
        // fresca siempre que la relación cargada no concuerde con la FK.
        $qualification = $milestone?->qualification;

        if (!is_null($milestone)
            && ((is_null($milestone->qualification_id) && !is_null($qualification))
                || (!is_null($milestone->qualification_id) && ($qualification?->id ?? null) !== $milestone->qualification_id))) {
            $qualification = is_null($milestone->qualification_id) ? null : Qualification::find($milestone->qualification_id);
        }

        $qualification ??= $curso?->qualification;

        if (is_null($qualification)) {
            return;
        }

        $r->skills_curso = $qualification->skills->sortBy('pivot.orden');

        foreach ($r->skills_curso as $skill) {
            $r->resultados[$skill->id] = new Resultado();
            $r->resultados[$skill->id]->porcentaje = $skill->pivot->percentage;

            if ($skill->peso_examen > 0) {
                $r->hayExamenes = true;
            }
        }

        foreach ($actividades as $actividad) {
            $puntuacion_actividad = $actividad->puntuacion * ($actividad->multiplicador ?: 1);
            $puntuacion_tarea = $actividad->tarea->puntuacion * ($actividad->multiplicador ?: 1);

            if ($puntuacion_actividad <= 0) {
                continue;
            }

            // Resolver competencias: Actividad > Unidad > Curso
            // (cualificación/unidad en colgante → null → se omite la actividad)
            if (!is_null($actividad->qualification_id)) {
                if (is_null($actividad->qualification)) {
                    // FK en colgante: la actividad se omite en el cálculo
                    continue;
                }
                $skills = $actividad->qualification->skills;
            } elseif (!is_null($actividad->unidad?->qualification_id)) {
                if (is_null($actividad->unidad?->qualification)) {
                    // FK en colgante: la actividad se omite en el cálculo
                    continue;
                }
                $skills = $actividad->unidad->qualification->skills;
            } else {
                $skills = $r->skills_curso;
            }

            if (is_null($skills)) {
                continue;
            }

            foreach ($skills as $skill) {
                $porcentaje = $skill->pivot?->percentage ?? 0;

                // Skill fuera de la cualificación del curso: se incorpora al DTO
                // con su propio percentage (sin crasar por asignación sobre null)
                if (!isset($r->resultados[$skill->id])) {
                    $r->resultados[$skill->id] = new Resultado();
                    $r->resultados[$skill->id]->porcentaje = $porcentaje;
                }

                $r->resultados[$skill->id]->peso_examen = $skill->peso_examen;

                if ($actividad->hasEtiqueta('base')) {
                    $r->resultados[$skill->id]->puntos_tarea += $puntuacion_tarea * ($porcentaje / 100);
                    $r->resultados[$skill->id]->puntos_totales_tarea += $puntuacion_actividad * ($porcentaje / 100);
                    $r->resultados[$skill->id]->num_tareas += 1;
                } elseif ($actividad->hasEtiqueta('examen')) {
                    $r->resultados[$skill->id]->puntos_examen += $puntuacion_tarea * ($porcentaje / 100);
                    $r->resultados[$skill->id]->puntos_totales_examen += $puntuacion_actividad * ($porcentaje / 100);
                    $r->resultados[$skill->id]->num_examenes += 1;
                } elseif ($actividad->hasEtiqueta('extra') || $actividad->hasEtiqueta('repaso')) {
                    $r->resultados[$skill->id]->puntos_tarea += $puntuacion_tarea * ($porcentaje / 100);
                    $r->resultados[$skill->id]->num_tareas += 1;
                }

                $r->resultados[$skill->id]->tarea += $puntuacion_tarea * ($porcentaje / 100);
                $r->resultados[$skill->id]->actividad += $puntuacion_actividad * ($porcentaje / 100);
            }
        }
    }

    /**
     * Verifica si todas las competencias superan el mínimo requerido por el curso.
     */
    private function verificarMinimoCompetencias(ResultadoCalificaciones $r, ?Curso $curso): void
    {
        $r->competencias_50_porciento = true;
        $r->minimo_competencias = $curso?->minimo_competencias;

        foreach ($r->resultados as $resultado) {
            if ($resultado->porcentaje_competencia() < $r->minimo_competencias) {
                $r->competencias_50_porciento = false;
            }
        }
    }

    /**
     * Comprueba si el alumno ha completado el mínimo de actividades obligatorias por unidad.
     * Usa colecciones precalculadas en memoria para evitar queries adicionales.
     */
    private function calcularActividadesObligatorias(
        ResultadoCalificaciones $r,
        ?Curso                  $curso,
        Collection              $unidades,
        Collection              $completadas_base_por_unidad,
        Collection              $num_actividades_base_por_unidad
    ): void
    {
        $minimo_entregadas = $curso?->minimo_entregadas;

        $r->actividades_obligatorias_superadas = true;
        $r->num_actividades_obligatorias = 0;

        foreach ($unidades as $unidad) {
            $num_base = $num_actividades_base_por_unidad->get($unidad->id, 0);

            if ($num_base > 0) {
                $r->num_actividades_obligatorias += $num_base;

                $completadas = $completadas_base_por_unidad->get($unidad->id, 0);

                if ($completadas < $num_base * $minimo_entregadas / 100) {
                    $r->actividades_obligatorias_superadas = false;
                }
            }
        }
    }

    /**
     * Calcula la nota ponderada por competencias y aplica el ajuste proporcional.
     * Devuelve la nota como float.
     */
    private function calcularNotaPonderada(
        ResultadoCalificaciones $r,
        ?Curso                  $curso,
        ?Milestone              $milestone,
                                $media_actividades_grupo,
        int                     $total_completadas
    ): float
    {
        $nota = 0;
        $porcentaje_total = 0;

        // Σ recorre todas las skills del DTO (las del curso más las incorporadas
        // desde cualificaciones de actividades/unidades), sin filtro por actividad:
        // una skill sin actividad aportará 0 al numerador pero entrará en el
        // denominador (spec R-EVAL-8).
        foreach ($r->resultados as $resultado) {
            $nota += ($resultado->porcentaje_competencia() / 100) * ($resultado->porcentaje / 100);
            $porcentaje_total += $resultado->porcentaje;
        }

        // Nota sobre 10
        $nota *= 10;

        // Evitar división por cero si no hay competencias con porcentaje
        if ($porcentaje_total == 0) {
            $porcentaje_total = 100;
        }

        $nota = ($nota / $porcentaje_total) * 100;

        // Ajuste proporcional: 100% completadas = 100% de nota
        // En evaluación parcial, ajustar según la media del grupo
        $r->numero_actividades_completadas = $total_completadas;

        $ajuste = $milestone?->ajuste_proporcional_nota ?: $curso?->ajuste_proporcional_nota;

        if ($ajuste === 'fijo' || $r->num_actividades_obligatorias > 0) {
            $nota = match ($ajuste) {
                'fijo' => $milestone && ($milestone->num_actividades_obligatorias ?? 0) > 0
                    ? $nota * ($r->numero_actividades_completadas / $milestone->num_actividades_obligatorias)
                    : -1,
                'media', 'mediana' => $media_actividades_grupo > 0
                    ? $nota * ($r->numero_actividades_completadas / $media_actividades_grupo)
                    : -1,
                default => $nota * ($r->numero_actividades_completadas / $r->num_actividades_obligatorias),
            };
        }

        return $nota;
    }

    /**
     * Calcula la puntuación total y obtenida por unidad usando actividades pre-indexadas.
     */
    private function calcularResultadosUnidades(
        ResultadoCalificaciones $r,
        Collection              $unidades,
        Collection              $actividades_por_unidad
    ): void
    {
        $r->resultados_unidades = [];

        foreach ($unidades as $unidad) {
            $resultado = new Resultado();

            foreach ($actividades_por_unidad->get($unidad->id, collect()) as $actividad) {
                $puntuacion_actividad = $actividad->puntuacion * ($actividad->multiplicador ?: 1);
                $puntuacion_tarea = $actividad->tarea->puntuacion * ($actividad->multiplicador ?: 1);

                if ($puntuacion_actividad > 0) {
                    $resultado->actividad += $puntuacion_actividad;
                    $resultado->tarea += $puntuacion_tarea;
                }
            }

            $r->resultados_unidades[$unidad->id] = $resultado;
        }
    }

    /**
     * Evalúa las pruebas de evaluación (unidades con etiqueta 'examen') y verifica el mínimo.
     * Usa $completadas_examen_por_unidad precalculado en memoria.
     */
    private function calcularPruebasEvaluacion(
        ResultadoCalificaciones $r,
        Collection              $unidades,
        Collection              $completadas_examen_por_unidad,
        ?Curso                  $curso
    ): void
    {
        $r->minimo_examenes = $curso?->minimo_examenes;
        $r->pruebas_evaluacion = true;
        $r->num_pruebas_evaluacion = 0;

        foreach ($unidades as $unidad) {
            $completadas_examen = $completadas_examen_por_unidad->get($unidad->id, 0);

            if ($unidad->hasEtiqueta('examen')
                && $completadas_examen > 0
                && $r->resultados_unidades[$unidad->id]->actividad > 0) {

                $r->num_pruebas_evaluacion += 1;
                $nota_examen = $r->resultados_unidades[$unidad->id]->tarea / $r->resultados_unidades[$unidad->id]->actividad;

                if ($nota_examen < $r->minimo_examenes / 100) {
                    $r->pruebas_evaluacion = false;
                }
            }
        }
    }

    /**
     * Evalúa los exámenes finales si la evaluación continua no fue superada.
     * Modifica $nota por referencia.
     */
    private function calcularExamenesFinales(
        ResultadoCalificaciones $r,
        Collection              $unidades,
        Collection              $completadas_examen_por_unidad,
        ?Curso                  $curso,
        float                   &$nota
    ): void
    {
        $r->minimo_examenes_finales = $curso?->minimo_examenes_finales;
        $r->examen_final = false;
        $r->examen_final_superado = false;

        if ($r->evaluacion_continua_superada) {
            return;
        }

        foreach ($unidades as $unidad) {
            $completadas_examen = $completadas_examen_por_unidad->get($unidad->id, 0);

            if ($unidad->hasEtiquetas(['examen', 'final'])
                && $completadas_examen > 0
                && $r->resultados_unidades[$unidad->id]->actividad > 0) {

                $nota_examen = $r->resultados_unidades[$unidad->id]->tarea / $r->resultados_unidades[$unidad->id]->actividad;

                if (!$r->examen_final) {
                    $r->examen_final = true;
                    $nota = 0;
                }

                if ($nota_examen * 10 > $nota) {
                    $nota = $nota_examen * 10;
                }

                if ($nota_examen >= $r->minimo_examenes_finales / 100) {
                    $r->examen_final_superado = true;
                }
            }
        }

        // Aplicar porcentaje tope de recuperación por examen final
        if ($r->examen_final && isset($curso->maximo_recuperable_examenes_finales)) {
            $nota = min($nota, $curso->maximo_recuperable_examenes_finales / 10);
        }
    }

    /**
     * Aplica la nota manual: si hay milestone, busca primero en milestone_user;
     * si no, aplica la nota del pivot curso_user. Modifica $nota por referencia.
     */
    private function aplicarNotaManual(ResultadoCalificaciones $r, ?Curso $curso, ?Milestone $milestone, float &$nota): void
    {
        if ($milestone !== null) {
            $temp = $this->milestones()->wherePivot('milestone_id', $milestone->id)->first();
            if ($temp !== null && isset($temp->pivot->nota)) {
                $r->hay_nota_manual = true;
                $nota = $temp->pivot->nota;
                if ($nota >= 5) {
                    $r->nota_manual_superada = true;
                }
            }
            // Con milestone activo, nunca aplicar la nota manual del curso
            return;
        }

        $temp = $this->cursos()->wherePivot('curso_id', $curso?->id)->first();

        if ($temp !== null && isset($temp->pivot->nota)) {
            $r->hay_nota_manual = true;
            $nota = $temp->pivot->nota;

            if ($nota >= 5) {
                $r->nota_manual_superada = true;
            }
        }
    }

    public function cache_clears()
    {
        return $this->hasMany(CacheClear::class);
    }

    public function clearCache(): void
    {
        Cache::tags('user_' . $this->id)->flush();
        Cache::forget("user.{$this->id}");
        Cache::forget("user.{$this->id}.{$this->getRememberToken()}");
        Cache::forget("roles_{$this->id}");
    }

    public function clearSession(): void
    {
        session()->forget([
            'filtrar_organization_actual',
            'filtrar_user_actual',
            'filtrar_curso_actual',
            'filtrar_milestone_actual',
            'tags_usuario',
            'tags_actividades',
            'profesor_filtro_etiquetas',
            'profesor_filtro_alumnos',
            'profesor_unidad_id_disponibles',
            'profesor_filtro_alumnos_bloqueados',
            'profesor_filtro_actividades_examen',
            'profesor_unidad_id_disponibles',
            'profesor_filtro_actividades_etiquetas',
            'num_enviadas',
        ]);
    }

    public function preferredLocale()
    {
        return setting_usuario('user_locale', $this) ?? App::getLocale();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults();
    }

    protected function casts(): array
    {
        return [
            'last_active' => 'datetime',
        ];
    }

    public function isMatriculado(Curso $curso)
    {
        $matricula = $this->cursos()->pluck('curso_id')->toArray();
        return in_array($curso->id, $matricula);
    }
}

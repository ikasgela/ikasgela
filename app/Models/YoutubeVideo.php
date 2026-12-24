<?php

namespace App\Models;

use App\Traits\PivoteRecurso;
use Bkwld\Cloner\Cloneable;
use Cohensive\OEmbed\Facades\OEmbed;
use GeneaLabs\LaravelModelCaching\Traits\Cachable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin IdeHelperYoutubeVideo
 */
class YoutubeVideo extends Model
{
    use Cachable;
    use Cloneable;
    use HasFactory;
    use PivoteRecurso;

    protected $fillable = [
        'titulo', 'descripcion', 'codigo',
        '__import_id', 'curso_id',
    ];

    public function actividades()
    {
        return $this
            ->belongsToMany(Actividad::class)
            ->withTimestamps();
    }

    public function getVideoHtmlAttribute()
    {
        $embed = OEmbed::get($this->codigo);

        if (!$embed) {
            return '';
        }

        return $embed->html(['rel' => 0, 'modestbranding' => 1]);
    }

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    public function pivote(Actividad $actividad)
    {
        return $this->pivoteDe($actividad, 'youtube_videos');
    }

    public function duplicar(?Curso $curso_destino)
    {
        $clon = $this->duplicate();
        if (is_null($curso_destino)) {
            $clon->titulo = $clon->titulo . ' (' . __('Copy') . ')';
        } else {
            $clon->curso_id = $curso_destino->id;
        }
        $clon->save();

        return $clon;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\Rubric;
use App\Traits\FiltroCurso;
use App\Traits\PaginarUltima;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RubricController extends Controller
{
    use FiltroCurso;
    use PaginarUltima;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:profesor|admin');
    }

    public function index(Request $request)
    {
        $cursos = Curso::orderBy('nombre')->get();

        $rubrics = $this->paginate_ultima($this->filtrar_por_curso($request, Rubric::class)->plantilla(), config('ikasgela.pagination_medium'));

        return view('rubrics.index', compact(['rubrics', 'cursos']));
    }

    public function create()
    {
        return view('rubrics.create');
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'titulo' => 'required',
        ]);

        Rubric::create([
            'titulo' => $request->input('titulo'),
            'titulo_visible' => $request->has('titulo_visible'),
            'descripcion' => $request->input('descripcion'),
            'descripcion_visible' => $request->has('descripcion_visible'),
            'plantilla' => $request->has('plantilla'),
            'completada' => $request->has('completada'),
            'curso_id' => $request->has('curso_id') ? request('curso_id') : Auth::user()->curso_actual()?->id,
        ]);

        return retornar();
    }

    public function show(Rubric $rubric)
    {
        return view('rubrics.show', compact(['rubric']));
    }

    public function edit(Rubric $rubric)
    {
        return view('rubrics.edit', compact(['rubric']));
    }

    public function update(Request $request, Rubric $rubric)
    {
        $this->validate($request, [
            'titulo' => 'required',
        ]);

        $rubric->update([
            'titulo' => $request->input('titulo'),
            'titulo_visible' => $request->has('titulo_visible'),
            'descripcion' => $request->input('descripcion'),
            'descripcion_visible' => $request->has('descripcion_visible'),
            'plantilla' => $request->has('plantilla'),
            'completada' => $request->has('completada'),
        ]);

        return retornar();
    }

    public function destroy(Rubric $rubric)
    {
        $rubric->delete();

        return back();
    }

    public function actividad(Actividad $actividad)
    {
        $rubrics = $actividad->rubrics()->get();

        $subset = $rubrics->pluck('id')->unique()->flatten()->toArray();
        $curso_actual = Auth::user()->curso_actual()->id;
        $disponibles = $this->paginate_ultima(Rubric::where('curso_id', $curso_actual)->where('plantilla', true)->whereNotIn('id', $subset));

        return view('rubrics.actividad', compact(['rubrics', 'disponibles', 'actividad']));
    }

    public function asociar(Actividad $actividad, Request $request)
    {
        $this->validate($request, [
            'seleccionadas' => 'required',
        ]);

        $recursos = Rubric::whereIn('id', request('seleccionadas'))->get()->keyBy('id');
        foreach (request('seleccionadas') as $recurso_id) {
            $actividad->rubrics()->attach($recursos[$recurso_id], [
                'orden' => Str::uuid7(),
                'columnas' => 12,
            ]);
        }

        return redirect(route('rubrics.actividad', ['actividad' => $actividad->id]));
    }

    public function desasociar(Actividad $actividad, Rubric $rubric, Request $request)
    {
        $actividad->rubrics()->detach($rubric);
        if ($request->boolean('volver_preview')) {
            return redirect(route('actividades.preview', ['actividad' => $actividad->id]));
        }

        return redirect(route('rubrics.actividad', ['actividad' => $actividad->id]));
    }

    public function duplicar(Rubric $rubric)
    {
        $rubric->duplicar(null);

        return redirect(route('rubrics.index'));
    }
}

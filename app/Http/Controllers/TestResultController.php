<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\TestResult;
use App\Traits\FiltroCurso;
use App\Traits\PaginarUltima;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TestResultController extends Controller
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

        $test_results = $this->paginate_ultima($this->filtrar_por_curso($request, TestResult::class)->plantilla(), config('ikasgela.pagination_medium'));

        return view('test_results.index', compact(['test_results', 'cursos']));
    }

    public function create()
    {
        return view('test_results.create');
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'titulo' => 'required',
            'num_preguntas' => 'required',
            'valor_correcta' => 'required',
            'valor_incorrecta' => 'required',
        ]);

        TestResult::create([
            'titulo' => $request->input('titulo'),
            'descripcion' => $request->input('descripcion'),
            'plantilla' => $request->has('plantilla'),
            'completado' => $request->has('completado'),
            'num_preguntas' => $request->input('num_preguntas'),
            'valor_correcta' => $request->input('valor_correcta'),
            'valor_incorrecta' => $request->input('valor_incorrecta'),
            'curso_id' => $request->has('curso_id') ? request('curso_id') : Auth::user()->curso_actual()?->id,
        ]);

        return retornar();
    }

    public function show(TestResult $test_result)
    {
        return view('test_results.show', compact(['test_result']));
    }

    public function edit(TestResult $test_result)
    {
        return view('test_results.edit', compact(['test_result']));
    }

    public function update(Request $request, TestResult $test_result)
    {
        $this->validate($request, [
            'titulo' => 'required',
            'num_preguntas' => 'required',
            'valor_correcta' => 'required',
            'valor_incorrecta' => 'required',
        ]);

        $test_result->update([
            'titulo' => $request->input('titulo'),
            'descripcion' => $request->input('descripcion'),
            'plantilla' => $request->has('plantilla'),
            'completado' => $request->has('completado'),
            'num_preguntas' => $request->input('num_preguntas'),
            'valor_correcta' => $request->input('valor_correcta'),
            'valor_incorrecta' => $request->input('valor_incorrecta'),
            'num_correctas' => $request->input('num_correctas'),
            'num_incorrectas' => $request->input('num_incorrectas'),
        ]);

        return retornar();
    }

    public function destroy(TestResult $test_result)
    {
        $test_result->delete();

        return back();
    }

    public function actividad(Actividad $actividad)
    {
        $test_results = $actividad->test_results()->get();

        $subset = $test_results->pluck('id')->unique()->flatten()->toArray();
        $curso_actual = Auth::user()->curso_actual()->id;
        $disponibles = $this->paginate_ultima(TestResult::where('curso_id', $curso_actual)->where('plantilla', true)->whereNotIn('id', $subset));

        return view('test_results.actividad', compact(['test_results', 'disponibles', 'actividad']));
    }

    public function asociar(Actividad $actividad, Request $request)
    {
        $this->validate($request, [
            'seleccionadas' => 'required',
        ]);

        foreach (request('seleccionadas') as $recurso_id) {
            $recurso = TestResult::find($recurso_id);
            $actividad->test_results()->attach($recurso, [
                'orden' => Str::uuid7(),
                'columnas' => 12,
            ]);
        }

        return redirect(route('test_results.actividad', ['actividad' => $actividad->id]));
    }

    public function desasociar(Actividad $actividad, TestResult $test_result, Request $request)
    {
        $actividad->test_results()->detach($test_result);
        if ($request->boolean('volver_preview')) {
            return redirect(route('actividades.preview', ['actividad' => $actividad->id]));
        }

        return redirect(route('test_results.actividad', ['actividad' => $actividad->id]));
    }

    public function duplicar(TestResult $test_result)
    {
        $test_result->duplicar(null);

        return redirect(route('test_results.index'));
    }

    public function toggle_titulo_visible(Actividad $actividad, TestResult $test_result)
    {
        $pivote = $test_result->pivote($actividad);
        $test_result_id = $pivote->test_result_id;

        $pivote->titulo_visible = !$pivote->titulo_visible;
        // Use updateExistingPivot to trigger cache invalidation
        $actividad->test_results()->updateExistingPivot($test_result_id, [
            'titulo_visible' => $pivote->titulo_visible,
        ]);

        return back();
    }

    public function toggle_descripcion_visible(Actividad $actividad, TestResult $test_result)
    {
        $pivote = $test_result->pivote($actividad);
        $test_result_id = $pivote->test_result_id;

        $pivote->descripcion_visible = !$pivote->descripcion_visible;
        // Use updateExistingPivot to trigger cache invalidation
        $actividad->test_results()->updateExistingPivot($test_result_id, [
            'descripcion_visible' => $pivote->descripcion_visible,
        ]);

        return back();
    }

    public function rellenar(Request $request, TestResult $test_result)
    {
        $this->validate($request, [
            'num_correctas' => 'required',
        ]);

        $test_result->update([
            'completado' => true,
            'num_correctas' => $request->input('num_correctas') + 0,
            'num_incorrectas' => $request->input('num_incorrectas') + 0,
        ]);

        return back();
    }
}

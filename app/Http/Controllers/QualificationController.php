<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Qualification;
use App\Traits\FiltroCurso;
use App\Traits\PaginarUltima;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QualificationController extends Controller
{
    use FiltroCurso;
    use PaginarUltima;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin');
    }

    public function index(Request $request)
    {
        $cursos = Curso::orderBy('nombre')->get();

        $qualifications = $this->paginate_ultima($this->filtrar_por_curso($request, Qualification::class), config('ikasgela.pagination_medium'));

        return view('qualifications.index', compact(['qualifications', 'cursos']));
    }

    public function create()
    {
        $cursos = Curso::orderBy('nombre')->get();

        $curso_actual = Curso::find(setting_usuario('curso_actual'));

        $skills_disponibles = $curso_actual?->skills ?: [];

        return view('qualifications.create', compact(['skills_disponibles', 'cursos', 'curso_actual']));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'curso_id' => 'required',
            'name' => 'required',
        ]);
        $this->validarPorcentajes($request);

        $qualification = Qualification::create([
            'curso_id' => $request->input('curso_id'),
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'template' => $request->has('template'),
        ]);

        if ($request->input('skills_seleccionados')) {
            foreach ($request->input('skills_seleccionados') as $skill) {
                $qualification->skills()->attach($skill, [
                    'percentage' => $request->input('percentage_' . $skill),
                    'orden' => Str::uuid7(),
                ]);
            }
        }

        return retornar();
    }

    public function show(Qualification $qualification)
    {
        abort(404);
    }

    public function edit(Qualification $qualification)
    {
        $cursos = Curso::orderBy('nombre')->get();

        $skills_asignados = $qualification->skills->sortBy('pivot.orden');

        $skills_disponibles = $qualification->curso->skills->diff($skills_asignados);

        $ids = $skills_asignados->pluck('pivot.orden')->toArray();

        return view('qualifications.edit', compact(['qualification', 'skills_disponibles', 'skills_asignados', 'cursos', 'ids']));
    }

    public function update(Request $request, Qualification $qualification)
    {
        $this->validate($request, [
            'curso_id' => 'required',
            'name' => 'required',
        ]);
        $this->validarPorcentajes($request);

        $qualification->update([
            'curso_id' => $request->input('curso_id'),
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'template' => $request->has('template'),
        ]);

        $qualification->skills()->detach();

        if ($request->input('skills_seleccionados')) {
            foreach ($request->input('skills_seleccionados') as $skill) {
                $qualification->skills()->attach($skill, [
                    'percentage' => $request->input('percentage_' . $skill),
                    'orden' => Str::uuid7(),
                ]);
            }
        }

        return retornar();
    }

    public function destroy(Qualification $qualification)
    {
        $qualification->delete();

        return back();
    }

    /**
     * R-EVAL-1: cada skill lleva un porcentaje entre 0 y 100 y el conjunto
     * de porcentajes de la cualificación debe sumar ≈ 100.
     */
    private function validarPorcentajes(Request $request): void
    {
        $skills = $request->input('skills_seleccionados') ?? [];
        $total = 0.0;
        $errors = [];

        foreach ($skills as $skill) {
            $percentage = $request->input('percentage_' . $skill);
            if (!is_numeric($percentage) || (float) $percentage < 0 || (float) $percentage > 100) {
                $errors['percentage_' . $skill] = __('Percentage must be a number between 0 and 100.');
            } else {
                $total += (float) $percentage;
            }
        }

        if (!empty($skills) && abs($total - 100) > 0.5) {
            $errors['skills_seleccionados'] = __('The skills percentages must add up to approximately 100.');
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function reordenar_skills(Request $request, Qualification $qualification)
    {
        $recursos = $qualification->skills()->get()->keyBy('pivot.orden');

        $a1 = $recursos->get(request('a1'));
        $a2 = $recursos->get(request('a2'));

        $temp = $a1->pivot->orden;
        $a1->pivot->orden = $a2->pivot->orden;
        $a2->pivot->orden = $temp;

        $a1->pivot->save();
        $a2->pivot->save();

        $qualification->save();

        return back();
    }

    public function duplicar(Qualification $qualification)
    {
        $qualification->duplicar(null);

        return redirect(route('qualifications.index'));
    }
}

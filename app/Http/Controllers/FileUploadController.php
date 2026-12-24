<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Curso;
use App\Models\FileUpload;
use App\Traits\FiltroCurso;
use App\Traits\PaginarUltima;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class FileUploadController extends Controller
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

        $file_uploads = $this->paginate_ultima($this->filtrar_por_curso($request, FileUpload::class)->plantilla(), config('ikasgela.pagination_medium'));

        return view('file_uploads.index', compact(['file_uploads', 'cursos']));
    }

    public function create()
    {
        return view('file_uploads.create');
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'titulo' => 'required',
            'max_files' => 'required',
        ]);

        FileUpload::create([
            'titulo' => $request->input('titulo'),
            'descripcion' => $request->input('descripcion'),
            'max_files' => $request->input('max_files'),
            'plantilla' => $request->has('plantilla'),
            'curso_id' => $request->has('curso_id') ? request('curso_id') : Auth::user()->curso_actual()?->id,
        ]);

        return retornar();
    }

    public function show(FileUpload $file_upload)
    {
        return view('file_uploads.show', compact(['file_upload']));
    }

    public function edit(FileUpload $file_upload)
    {
        return view('file_uploads.edit', compact('file_upload'));
    }

    public function update(Request $request, FileUpload $file_upload)
    {
        $this->validate($request, [
            'titulo' => 'required',
            'max_files' => 'required',
        ]);

        $file_upload->update([
            'titulo' => $request->input('titulo'),
            'descripcion' => $request->input('descripcion'),
            'max_files' => $request->input('max_files'),
            'plantilla' => $request->has('plantilla'),
        ]);

        return retornar();
    }

    public function destroy(FileUpload $file_upload)
    {
        $file_upload->delete_with_files();

        return back();
    }

    public function actividad(Actividad $actividad)
    {
        $file_uploads = $actividad->file_uploads()->get();

        $subset = $file_uploads->pluck('id')->unique()->flatten()->toArray();
        $curso_actual = Auth::user()->curso_actual()->id;
        $disponibles = $this->paginate_ultima(FileUpload::where('curso_id', $curso_actual)->where('plantilla', true)->whereNotIn('id', $subset));

        return view('file_uploads.actividad', compact(['file_uploads', 'disponibles', 'actividad']));
    }

    public function asociar(Actividad $actividad, Request $request)
    {
        $this->validate($request, [
            'seleccionadas' => 'required',
        ]);

        $recursos = FileUpload::whereIn('id', request('seleccionadas'))->get()->keyBy('id');
        foreach (request('seleccionadas') as $recurso_id) {
            $actividad->file_uploads()->attach($recursos[$recurso_id], ['orden' => Str::uuid7()]);
        }

        return redirect(route('file_uploads.actividad', ['actividad' => $actividad->id]));
    }

    public function desasociar(Actividad $actividad, FileUpload $file_upload, Request $request)
    {
        $actividad->file_uploads()->detach($file_upload);
        if ($request->boolean('volver_preview')) {
            return redirect(route('actividades.preview', ['actividad' => $actividad->id]));
        }

        return redirect(route('file_uploads.actividad', ['actividad' => $actividad->id]));
    }

    public function toggle_titulo_visible(Actividad $actividad, FileUpload $file_upload)
    {
        $pivote = $file_upload->pivote($actividad);
        $file_upload_id = $pivote->file_upload_id;

        $pivote->titulo_visible = !$pivote->titulo_visible;
        // Use updateExistingPivot to trigger cache invalidation
        $actividad->file_uploads()->updateExistingPivot($file_upload_id, [
            'titulo_visible' => $pivote->titulo_visible,
        ]);

        return back();
    }

    public function toggle_descripcion_visible(Actividad $actividad, FileUpload $file_upload)
    {
        $pivote = $file_upload->pivote($actividad);
        $file_upload_id = $pivote->file_upload_id;

        $pivote->descripcion_visible = !$pivote->descripcion_visible;
        // Use updateExistingPivot to trigger cache invalidation
        $actividad->file_uploads()->updateExistingPivot($file_upload_id, [
            'descripcion_visible' => $pivote->descripcion_visible,
        ]);

        return back();
    }

    public function duplicar(FileUpload $file_upload)
    {
        $file_upload->duplicar(null);

        return redirect(route('file_uploads.index'));
    }
}

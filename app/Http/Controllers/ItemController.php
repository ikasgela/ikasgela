<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Pregunta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ItemController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:profesor|admin');
    }

    public function index()
    {
        abort(404);
    }

    public function create()
    {
        abort(404);
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'texto' => 'required',
            'pregunta_id' => 'required',
        ]);

        $item = Item::create([
            'pregunta_id' => $request->input('pregunta_id'),
            'texto' => $request->input('texto'),
            'correcto' => $request->has('correcto'),
            'seleccionado' => $request->has('seleccionado'),
            'feedback' => $request->input('feedback'),
            'orden' => $request->input('orden'),
        ]);

        $item->orden = $item->id;
        $item->save();

        return retornar();
    }

    public function show(Item $item)
    {
        abort(404);
    }

    public function edit(Item $item)
    {
        $this->verificarAccesoAItem($item);

        $preguntas = Pregunta::orderBy('titulo')->get();

        return view('items.edit', compact(['item', 'preguntas']));
    }

    public function update(Request $request, Item $item)
    {
        $this->verificarAccesoAItem($item);

        $this->validate($request, [
            'texto' => 'required',
            'pregunta_id' => 'required',
        ]);

        $item->update([
            'pregunta_id' => $request->input('pregunta_id'),
            'texto' => $request->input('texto'),
            'correcto' => $request->has('correcto'),
            'seleccionado' => $request->has('seleccionado'),
            'feedback' => $request->input('feedback'),
            'orden' => $request->input('orden'),
        ]);

        return retornar();
    }

    public function destroy(Item $item)
    {
        $this->verificarAccesoAItem($item);

        $item->delete();

        return back();
    }

    public function anyadir(Pregunta $pregunta)
    {
        return view('items.anyadir', compact('pregunta'));
    }

    public function reordenar(Item $a1, Item $a2)
    {
        $temp = $a1->orden;
        $a1->orden = $a2->orden;
        $a2->orden = $temp;

        $a1->save();
        $a2->save();

        return back();
    }

    public function duplicar(Item $item)
    {
        $clon = $item->duplicate();
        $clon->texto = $clon->texto . " (" . __("Copy") . ')';
        $clon->save();

        return back();
    }

    private function verificarAccesoAItem(Item $item): void
    {
        $cuestionario = $item->pregunta->cuestionario;
        $curso_actual_id = Auth::user()->curso_actual()?->id;
        abort_unless(
            Auth::user()->hasRole('admin') || $cuestionario->curso_id === $curso_actual_id,
            403
        );
    }
}

<div class="d-flex flex-row flex-wrap justify-content-between align-items-baseline mb-3">
    <h2 class="text-muted font-xl">{{ !is_null($curso) ? $curso->category->period->organization->name.' » '.$curso->category->period->name.' » '.$curso->nombre : '' }}</h2>
</div>

<div class="table-responsive">
    <table class="table table-hover">
        <thead class="thead-dark">
        <tr>
            <th>{{ __('Unit') }}</th>
            <th>{{ __('Activity') }}</th>
            @foreach($alumnos as $alumno)
                <th class="text-center">{{ $alumno->surname }} {{ $alumno->name }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @php($alterna = true)
        @php($unidad_anterior = null)
        @foreach($unidades as $unidad)
            @foreach($plantillas->where('unidad_id', $unidad->id) as $plantilla)
                @php($fondo = $plantilla->destacada || $plantilla->divisor ? 'background-color: #ffc107' : ($alterna ? 'background-color: #cccccc' : ''))
                <tr>
                    <td style="{{ $fondo }}">{{ $unidad_anterior == null || $unidad_anterior->id != $unidad->id ? $unidad->nombre : '' }}</td>
                    <td style="{{ $fondo }}">
                        {{ $plantilla->nombre }}
                        @if($plantilla->tags)
                            <br><small class="text-muted">{{ $plantilla->tags }}</small>
                        @endif
                    </td>
                    @foreach($alumnos as $alumno)
                        @php($tarea = $tareas_mapa[$plantilla->id][$alumno->id] ?? null)
                        <td class="text-center" style="{{ $fondo }}">
                            @if($tarea)
                                <span class="badge bg-secondary">{{ $tarea->estado }}</span>
                                @if(!is_null($tarea->puntuacion))
                                    <br><small>{{ $tarea->puntuacion }}</small>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
                @php($alterna = !$alterna)
            @endforeach
            @php($unidad_anterior = $unidad)
        @endforeach
        </tbody>
    </table>
</div>

<div>
    <p class="text-center text-muted font-xs">{{ now()->isoFormat('L LT') }}</p>
</div>

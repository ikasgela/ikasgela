@extends('layouts.app')

@section('content')

    <div class="d-flex flex-row flex-wrap justify-content-between align-items-baseline mb-3">
        <h1>{{ __('Control panel') }}
            @include('partials.boton_recargar')
        </h1>
        <h2 class="text-muted">{{ Auth::user()->curso_actual()?->pretty_name }}</h2>
    </div>

    <div class="d-flex justify-content-end">
        <div class="btn-toolbar" role="toolbar">

            {{ html()->form('POST', route('profesor.index.filtro'))->open() }}
            {{ html()->submit(__('Alphabetic order'))
                    ->class(['btn btn-sm mx-1 mb-3', session('profesor_filtro_alumnos') == 'A' ? 'btn-secondary' : 'btn-outline-secondary']) }}
            {{ html()->hidden('filtro_alumnos', 'A') }}
            {{ html()->form()->close() }}

            {{ html()->form('POST', route('profesor.index.filtro'))->open() }}
            {{ html()->submit(__('Pending review'))
                    ->class(['btn btn-sm mx-1 mb-3', session('profesor_filtro_alumnos') == 'R' ? 'btn-secondary' : 'btn-outline-secondary']) }}
            {{ html()->hidden('filtro_alumnos', 'R') }}
            {{ html()->form()->close() }}

            {{ html()->form('POST', route('profesor.index.filtro'))->open() }}
            {{ html()->submit(__('Only active tasks'))
                    ->class(['btn btn-sm mx-1 mb-3', session('profesor_filtro_alumnos') == 'ACT' ? 'btn-secondary' : 'btn-outline-secondary']) }}
            {{ html()->hidden('filtro_alumnos', 'ACT') }}
            {{ html()->form()->close() }}

            {{ html()->form('POST', route('profesor.index.filtro'))->open() }}
            {{ html()->submit(__('Progress'))
                    ->class(['btn btn-sm mx-1 mb-3', session('profesor_filtro_alumnos') == 'P' ? 'btn-secondary' : 'btn-outline-secondary']) }}
            {{ html()->hidden('filtro_alumnos', 'P') }}
            {{ html()->form()->close() }}

            {{ html()->form('POST', route('profesor.index.filtro'))->open() }}
            {{ html()->submit(trans_choice('tasks.expired', 2))
                    ->class(['btn btn-sm mx-1 mb-3', session('profesor_filtro_alumnos') == 'C' ? 'btn-secondary' : 'btn-outline-secondary']) }}
            {{ html()->hidden('filtro_alumnos', 'C') }}
            {{ html()->form()->close() }}

            <span class="mx-1"></span>

            {{ html()->form('POST', route('profesor.index.filtro'))->open() }}
            {{ html()->submit(session('profesor_filtro_alumnos_bloqueados') == 'B' ? __('Hide blocked') : __('Show blocked'))
                    ->class(['btn btn-sm mx-1 mb-3', session('profesor_filtro_alumnos_bloqueados') == 'B' ? 'btn-primary' : 'btn-outline-secondary']) }}
            {{ html()->hidden('filtro_alumnos_bloqueados', 'B') }}
            {{ html()->form()->close() }}

            {{ html()->form('POST', route('profesor.index.filtro'))->open() }}
            {{ html()->submit(__('Clear filters'))
                    ->class(['btn btn-sm mx-1 mb-3', (session('profesor_filtro_etiquetas') == 'S' || session('profesor_filtro_actividades_etiquetas') == 'S') ? 'btn-primary' : 'btn-outline-secondary']) }}
            {{ html()->hidden('filtro_etiquetas', 'N') }}
            {{ html()->form()->close() }}

            <span class="mx-1"></span>

            @isset($curso_actual)
                {{ html()->form('POST', route('actividades.ampliar_todas', $curso_actual))->open() }}
                {{ html()->submit(__('Extend all deadlines'))
                        ->class(['btn btn-sm mx-1 mb-3 btn-outline-secondary']) }}
                {{ html()->form()->close() }}

                <span class="mx-1"></span>
            @endisset

            {{ html()->form('POST', route('profesor.index.filtro'))->open() }}
            {{ html()->submit(__('Exams'))
                    ->class(['btn btn-sm ms-1 mb-3', session('profesor_filtro_actividades_examen') == 'E' ? 'btn-primary' : 'btn-outline-secondary']) }}
            {{ html()->hidden('filtro_actividades_examen', 'E') }}
            {{ html()->form()->close() }}

            {{ html()->form('POST', route('profesor.limpiar_cache'))->open() }}
            {{ html()->submit('<i class="bi bi-recycle"></i>')
                    ->attribute('title', __('Clear cache'))
                    ->class(['btn btn-sm ms-3 mb-3 btn-outline-secondary']) }}
            {{ html()->form()->close() }}
        </div>
    </div>

    @if(session('profesor_filtro_alumnos') == 'ACT')
        @include('profesor.partials.tabla_activas')
    @else
        @include('profesor.partials.tabla_usuarios')
        @include('profesor.partials.disponibles_grupo')
    @endif
@endsection

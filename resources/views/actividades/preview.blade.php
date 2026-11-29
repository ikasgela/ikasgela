@extends('layouts.app')

@section('content')

    @include('partials.titular', ['titular' => __('Preview')])

    @if(Auth::user()->hasAnyRole(['admin','profesor']))
        <div class="d-flex align-items-center mb-3">
            @include('actividades.partials.botones_navegar')
            <div class="ms-2"></div>
            @include('actividades.partials.preview_siguiente')
        </div>
    @endif

    @include('partials.tutorial', [
        'color' => 'success',
        'texto' => trans('tutorial.vista_previa')
    ])

    <div class="row">
        <div class="col-md-12">
            {{-- Tarjeta --}}
            <div class="card tarea-card mb-3">
                <div class="card-header d-flex justify-content-between">
                    <span>{{ $actividad->unidad->curso->nombre }} » {{ $actividad->unidad->nombre }}</span>
                    @if(Auth::user()->hasAnyRole(['admin','profesor']) && Route::currentRouteName() == 'actividades.preview')
                        <div>
                            <a title="{{ __('Edit') }}"
                               href="{{ route('actividades.edit', [$actividad->id]) }}"
                               class='text-white'><i class="bi bi-pencil-square"></i></a>
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            @include('actividades.partials.encabezado_con_etiquetas')
                            <p>{{ $actividad->descripcion }}</p>
                        </div>
                        @if(Auth::user()->hasAnyRole(['admin','profesor']) && Route::currentRouteName() == 'actividades.preview')
                            <div class="d-flex">
                                <div class='btn-group me-3'>
                                    {{ html()->form('POST', route('actividades.revisar', $actividad->id))->open() }}
                                    {{ html()
                                        ->submit('<i class="bi '. ($actividad->fecha_revision ? 'bi-clipboard-check' : 'bi-clipboard-x') . '"></i>')
                                        ->name('revisar')
                                        ->class(['btn btn-sm', $actividad->fecha_revision ? 'btn-light' : 'btn-warning' ])
                                        ->attribute('title',  $actividad->fecha_revision ? __('Reviewed') . ': '. $actividad->fecha_revision->isoFormat('L - LTS') : __('Not reviewed'))
                                    }}
                                    {{ html()->form()->close() }}
                                </div>
                                <div class='btn-group me-3'>
                                    {{ html()->form('POST', route('actividades.toggle_destacada', $actividad->id))->open() }}
                                    {{ html()
                                        ->submit('<i class="bi bi-star"></i>')
                                        ->name('revisar')
                                        ->class(['btn btn-sm rounded-end-0', $actividad->destacada ? 'btn-warning' : 'btn-light'])
                                        ->attribute('title',  $actividad->destacada ? __('Highlighted') : __('Not highlighted'))
                                    }}
                                    {{ html()->form()->close() }}
                                    {{ html()->form('POST', route('actividades.toggle_divisor', $actividad->id))->open() }}
                                    {{ html()
                                        ->submit('<i class="bi bi-hr"></i>')
                                        ->name('revisar')
                                        ->class(['btn btn-sm rounded-start-0', $actividad->divisor ? 'btn-warning' : 'btn-light'])
                                        ->attribute('title',  $actividad->divisor ? __('Divider') : __('Not a divider'))
                                    }}
                                    {{ html()->form()->close() }}
                                </div>
                                @include('partials.botones_recursos')
                                <div class='btn-group ms-3'>
                                    <a title="{{ __('Sort resources') }}"
                                       href="{{ route('actividades.show', [$actividad->id]) }}"
                                       class='btn btn-light btn-sm'><i class="bi bi-arrow-down-up"></i></a>
                                </div>
                                @if($actividad->plantilla)
                                    <div class='btn-group ms-2'>
                                        <a title="{{ __('Allowed apps and URLs') }}"
                                           href="{{ route('safe_exam.allowed', [$actividad->safe_exam?->id ?: App\Models\SafeExam::create(['actividad_id' => $actividad->id])->id]) }}"
                                           class='btn btn-light btn-sm'><i class="bi bi-shield-check"></i></a>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                @include('partials.tarjetas_actividad')
            </div>
            {{-- Fin tarjeta--}}
        </div>
    </div>

    @if(Auth::user()->hasAnyRole(['admin','profesor']))

        @include('partials.subtitulo', ['subtitulo' => __('Feedback messages')])

        @if($feedbacks->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="thead-dark">
                    <tr>
                        <th>#</th>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Order') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($feedbacks as $feedback)
                        <tr>
                            <td>{{ $feedback->id }}</td>
                            <td>{{ $feedback->titulo }}</td>
                            <td>
                                @include('partials.botones_reordenar', ['ruta' => 'feedbacks.reordenar'])
                            </td>
                            <td>
                                {{ html()->form('DELETE', route('feedbacks.destroy', $feedback->id))->open() }}
                                <div class='btn-group'>
                                    <a title="{{ __('Edit') }}"
                                       href="{{ route('feedbacks.edit', [$feedback->id]) }}"
                                       class='btn btn-light btn-sm'><i class="bi bi-pencil-square"></i></a>
                                    @include('partials.boton_borrar')
                                </div>
                                {{ html()->form()->close() }}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="mb-3">
            <a class="btn btn-primary"
               href="{{ route('feedbacks.create_actividad', ['actividad' => $actividad->id]) }}">
                {{ __('New feedback message') }}
            </a>
        </div>
    @endif

    @include('partials.backbutton')
@endsection

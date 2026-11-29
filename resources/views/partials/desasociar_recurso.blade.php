@if(Auth::user()->hasAnyRole(['admin','profesor'])
    && Route::currentRouteName() == 'actividades.preview'
    && isset($actividad) && $actividad !== null)
<form method="POST"
      action="{{ route($ruta . '.desasociar', ['actividad' => $actividad->id, $parametro => $recurso->id]) }}"
      class="d-inline">
    @csrf
    @method('DELETE')
    <input type="hidden" name="volver_preview" value="1">
    {{ html()
        ->submit('<i class="bi bi-trash3 text-danger"></i>')
        ->class('ms-2 border-0 bg-transparent p-0 text-link-light')
        ->attribute('title', __('Detach'))
        ->attribute('onclick', "single_click_confirmar(event, this, '" . __('Confirmation needed') . "', '". __('Are you sure?') ."', '". __('Confirm'). "', '". __('Cancel') ."');")
    }}
</form>
@endif

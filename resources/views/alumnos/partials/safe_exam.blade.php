@if(!empty($user->curso_actual()->safe_exam?->token) && ($user->num_actividades_en_curso_seb() > 0 || $user->num_actividades_enviadas_seb() > 0) && !$user->curso_actual()?->token_valido())
    <div class="row">
        <div class="col-md-12">
            <div class="card mb-3">
                <div class="card-header text-bg-warning">
                    <span><i class="bi bi-exclamation-triangle-fill"></i></span>
                    <span class="ms-2">{{ __("Safe Exam Browser required") }}</span></span>
                </div>
                <div class="card-body">
                    <p>{{ __("Some of the tasks require Safe Exam Browser to access them.") }}</p>
                    <a href="{{ $sebs_url }}"
                       class="btn btn-primary">{{ __('Open Safe Exam Browser') }}</a>
                    @if(Auth::user()->isImpersonated())
                        <a href="{{ route('safe_exam.config_seb', [$user->curso_actual()->safe_exam?->id ?: App\Models\SafeExam::create(['curso_id' => $user->curso_actual()->id])->id]) }}"
                           title="{{ __('Download SEB configuration file') }}"
                           class="btn btn-light ms-2" role="button">
                            <i class="bi bi-download"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@elseif(!empty($user->curso_actual()->safe_exam?->token) && $user->num_actividades_en_curso_examen() == 0 && $user->num_actividades_enviadas_seb() > 0 && $user->curso_actual()?->token_valido())
    <div class="row">
        <div class="col-md-12">
            <div class="card mb-3">
                <div class="card-header text-bg-warning">
                    <span><i class="bi bi-exclamation-triangle-fill"></i></span>
                    <span class="ms-2">{{ __("Safe Exam Browser") }}</span></span>
                </div>
                <div class="card-body">
                    <p>{{ __("You are currently in a Safe Exam Browser session.") }}</p>
                    <a href="{{ $sebs_exit_url }}"
                       class="btn btn-primary">{{ __('Quit Safe Exam Browser') }}</a>
                </div>
            </div>
        </div>
    </div>
@endif

<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\SafeExam;
use App\Models\Tarea;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Pdp\Rules;

class SafeExamController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['config_seb']);
    }

    public function index()
    {
        $cursos = Curso::all();

        return view('safe_exam.index', compact('cursos'));
    }

    public function reset_token(Curso $curso)
    {
        $safe_exam = SafeExam::firstOrNew(['curso_id' => $curso->id]);

        $safe_exam->token = SafeExam::new_token();
        $safe_exam->save();

        return back();
    }

    public function delete_token(Curso $curso)
    {
        $safe_exam = SafeExam::firstOrNew(['curso_id' => $curso->id]);

        $safe_exam->token = '';
        $safe_exam->save();

        return back();
    }

    public function reset_quit_password(Curso $curso)
    {
        $safe_exam = SafeExam::firstOrNew(['curso_id' => $curso->id]);

        $safe_exam->quit_password = SafeExam::new_quit_password();
        $safe_exam->save();

        return back();
    }

    public function delete_quit_password(Curso $curso)
    {
        $safe_exam = SafeExam::firstOrNew(['curso_id' => $curso->id]);

        $safe_exam->quit_password = '';
        $safe_exam->save();

        return back();
    }

    public function config_seb(Curso $curso, Request $request)
    {
        $safe_exam = $curso->safe_exam;

        if (is_null($safe_exam)) {
            abort('404');
        }

        // El usuario se identifica por un token opaco en la URL (generado por el
        // banner del alumno). Si no hay token válido, se intenta con la sesión web
        // (p. ej. la administración impersonando al alumno). Si tampoco se identifica,
        // se devuelve la configuración del curso, que es la petición genérica.
        $usuario = null;

        $token = $request->query('token');

        if ($token) {
            $entry = Cache::get("seb_config_token:$token");

            if ($entry && (int) $entry['curso_id'] === $curso->id) {
                $usuario = User::find($entry['user_id']);
            }
        }

        if ($usuario === null) {
            $usuario = Auth::user();
        }

        $ruta = Storage::disk('seb')->path('/');

        $path = $ruta . '/template.xml';
        $xml = file_get_contents($path);

        $xml = Str::replace('IKASGELA_TOKEN', $safe_exam->token, $xml);
        $xml = Str::replace('IKASGELA_URL', 'https://' . request()->getHost(), $xml);
        $xml = Str::replace('IKASGELA_QUIT_PASSWORD', hash('sha256', (string) $safe_exam->quit_password), $xml);
        $xml = Str::replace('IKASGELA_EXIT_URL', LaravelLocalization::getNonLocalizedURL(route('safe_exam.exit_seb', hash('sha256', (string) $safe_exam->quit_password))), $xml);

        $xml = Str::replace('SAFE_EXAM_HOST', $this->get_domain(request()->getHost()), $xml);

        if ($safe_exam->full_screen) {
            $xml = Str::replace('IKASGELA_FULLSCREEN', '1', $xml);
        } else {
            $xml = Str::replace('IKASGELA_FULLSCREEN', '0', $xml);
        }

        if ($safe_exam->show_toolbar) {
            $xml = Str::replace('IKASGELA_TOOLBAR', 'true', $xml);
        } else {
            $xml = Str::replace('IKASGELA_TOOLBAR', 'false', $xml);
        }

        $allowed_apps = $this->allowedApps($curso, $safe_exam, $usuario);

        $xml_allowed_apps = '';
        foreach ($allowed_apps as $app) {
            $xml_fragment = file_get_contents($ruta . '/allowed_app_template.xml');
            $xml_fragment = Str::replace('SAFE_EXAM_APP_TITLE', $app->title, $xml_fragment);
            $xml_fragment = Str::replace('SAFE_EXAM_APP_EXECUTABLE', $app->executable, $xml_fragment);
            $xml_fragment = Str::replace('SAFE_EXAM_APP_PATH', $app->path, $xml_fragment);
            $xml_fragment = Str::replace('SAFE_EXAM_APP_ICON', $app->show_icon ? 'true' : 'false', $xml_fragment);
            $xml_fragment = Str::replace('SAFE_EXAM_APP_FORCE_CLOSE', $app->force_close ? 'true' : 'false', $xml_fragment);
            $xml_fragment = Str::replace('SAFE_EXAM_APP_IDENTIFIER', $app->identifier, $xml_fragment);
            $xml_fragment = Str::replace('SAFE_EXAM_APP_OS', $app->os, $xml_fragment); // 1 Windows, 0 macOS

            $xml_allowed_apps .= $xml_fragment;
        }
        $xml = Str::replace('SAFE_EXAM_ALLOWED_APPS', $xml_allowed_apps, $xml);

        $allowed_urls = $this->allowedUrls($curso, $safe_exam, $usuario);

        $domain = (string) $this->get_domain(request()->getHost());
        $xml_allowed_urls_regex_fragments = [
            '^.*?:\/\/((((' . preg_quote($domain) . ')|(.*?\.' . preg_quote($domain) . ')))|(((' . preg_quote($domain) . ')|(.*?\.' . preg_quote($domain) . '))\/.*?))(()|(\?.*?))$',
        ];
        foreach ($allowed_urls as $url) {
            if (!$url->disabled) {

                $protocol = parse_url((string) $url->url, PHP_URL_SCHEME);
                $host = parse_url((string) $url->url, PHP_URL_HOST);
                $path = parse_url((string) $url->url, PHP_URL_PATH);

                $path = Str::replaceStart('/', '', $path);
                $path = Str::replaceEnd('/*', '', $path);

                if (!empty($protocol) && !Str::startsWith($protocol, 'http') && $host == '*') {
                    // app://*
                    $regex_template = '^PROTOCOL:\/\/((((.*?)|(.*?\..*?)))|(((.*?)|(.*?\..*?))\/.*?))(()|(\?.*?))$';
                    $regex_template = Str::replace('PROTOCOL', $protocol, $regex_template);
                } elseif (!empty($host) && !empty($path)) {
                    // https://host/path/*
                    $regex_template = '^.*?:\/\/((HOST)|(.*?\.HOST))\/((PATH.*?)|(PATH.*?))(()|(\?.*?))$';
                    $regex_template = Str::replace('HOST', preg_quote($host), $regex_template);
                    $regex_template = Str::replace('PATH', preg_quote($path), $regex_template);
                } elseif (!empty($host)) {
                    // https://host/*
                    $regex_template = '^.*?:\/\/((((HOST)|(.*?\.HOST)))|(((HOST)|(.*?\.HOST))\/.*?))(()|(\?.*?))$';
                    $regex_template = Str::replace('HOST', preg_quote($host), $regex_template);
                } else {
                    continue;
                }
                $xml_allowed_urls_regex_fragments[] = $regex_template;
            }
        }
        // Un solo string con los regex unidos por ';', como hace la herramienta de configuración del SEB
        $xml_whitelist_regex = implode(';', $xml_allowed_urls_regex_fragments);
        $xml = Str::replace('SAFE_EXAM_WHITELIST_REGEX', $xml_whitelist_regex, $xml);

        $xml_allowed_urls = '';
        foreach ($allowed_urls as $url) {
            if (!$url->disabled) {
                $xml_fragment = file_get_contents($ruta . '/allowed_url_filter_template.xml');

                $xml_fragment = Str::replace('SAFE_EXAM_URL', $url->url, $xml_fragment);

                $xml_allowed_urls .= $xml_fragment;
            }
        }
        $xml = Str::replace('SAFE_EXAM_ALLOWED_URLS', $xml_allowed_urls, $xml);

        return response()->streamDownload(function () use ($xml) {
            echo $xml;
        }, 'config.seb');
    }

    /**
     * Devuelve las apps permitidas del curso más las de las actividades seb
     * asignadas al usuario (propia + plantilla), sin duplicados y sin deshabilitadas.
     */
    private function allowedApps(Curso $curso, SafeExam $safe_exam, ?User $usuario)
    {
        $apps = $safe_exam->allowed_apps->filter(fn ($app) => !$app->disabled)->values();

        if ($usuario !== null) {
            foreach ($this->actividadesAsignadas($usuario, $curso) as $actividad) {
                foreach (array_filter([$actividad->safe_exam, $actividad->original?->safe_exam]) as $config) {
                    foreach ($config->allowed_apps->filter(fn ($app) => !$app->disabled) as $app) {
                        $key = $app->title . '|' . $app->executable;
                        $ya_existia = $apps->first(fn ($a) => $a->title . '|' . $a->executable === $key);

                        if (is_null($ya_existia)) {
                            $apps->push($app);
                        }
                    }
                }
            }
        }

        return $apps->values();
    }

    /**
     * Devuelve las URLs permitidas del curso más las de las actividades seb
     * asignadas al usuario (propia + plantilla), sin duplicados y sin deshabilitadas.
     */
    private function allowedUrls(Curso $curso, SafeExam $safe_exam, ?User $usuario)
    {
        $urls = $safe_exam->allowed_urls->filter(fn ($url) => !$url->disabled)->values();

        if ($usuario !== null) {
            foreach ($this->actividadesAsignadas($usuario, $curso) as $actividad) {
                foreach (array_filter([$actividad->safe_exam, $actividad->original?->safe_exam]) as $config) {
                    foreach ($config->allowed_urls->filter(fn ($url) => !$url->disabled) as $url) {
                        $ya_existia = $urls->first(fn ($u) => $u->url === $url->url);

                        if (is_null($ya_existia)) {
                            $urls->push($url);
                        }
                    }
                }
            }
        }

        return $urls->values();
    }

    /**
     * Actividades seb asignadas al usuario dentro del curso (instancias y
     * plantillas) que aún no han sido enviadas para revisar.
     */
    private function actividadesAsignadas(User $usuario, Curso $curso)
    {
        return Tarea::where('user_id', $usuario->id)
            ->whereNull('deleted_at')
            ->whereIn('estado', [10, 20, 21])
            ->whereHas('actividad.unidad.curso', fn ($q) => $q->where('id', $curso->id))
            ->whereHas('actividad', fn ($q) => $q->tag('seb'))
            ->with(['actividad' => fn ($q) => $q->with([
                'original.safe_exam.allowed_apps',
                'original.safe_exam.allowed_urls',
                'safe_exam.allowed_apps',
                'safe_exam.allowed_urls',
            ])])
            ->get()
            ->map(fn ($tarea) => $tarea->actividad)
            ->filter()
            ->unique('id')
            ->values()
            ->all();
    }

    public function exit_seb(string $quit_password_hash)
    {
        // Validar el hash contra la quit_password de los SafeExams del sistema:
        // sin coincidencia no hay salida posible (R-ALU-13)
        $valid = SafeExam::whereNotNull('quit_password')
            ->get()
            ->contains(fn (SafeExam $safe_exam) => hash('sha256', (string) $safe_exam->quit_password) === $quit_password_hash);

        if (!$valid) {
            abort(403);
        }

        return view('safe_exam.exit');
    }

    public function allowed(SafeExam $safe_exam)
    {
        return view('safe_exam.allowed', compact('safe_exam'));
    }

    public function get_domain($host)
    {
        $ruta = Storage::disk('seb')->path('/');
        $publicSuffixList = Rules::fromPath($ruta . '/public_suffix_list.dat.txt');

        return $publicSuffixList->resolve($host)->registrableDomain()->toString();
    }

    public function edit(SafeExam $safe_exam)
    {
        // A nivel de plantilla solo se configura URLs/apps (no token/flags).
        abort_if($safe_exam->actividad_id !== null, 404);

        return view('safe_exam.configure', compact('safe_exam'));
    }

    public function update(Request $request, SafeExam $safe_exam)
    {
        // A nivel de plantilla solo se configura URLs/apps (no token/flags).
        abort_if($safe_exam->actividad_id !== null, 404);

        $safe_exam->update([
            'full_screen' => $request->has('full_screen'),
            'show_toolbar' => $request->has('show_toolbar'),
        ]);

        return redirect()->route('safe_exam.index');
    }
}

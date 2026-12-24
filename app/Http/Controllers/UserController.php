<?php

namespace App\Http\Controllers;

use App\Jobs\BorrarUsuario;
use App\Models\Curso;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Traits\FiltroUsuario;
use App\Traits\PaginarUltima;
use App\Traits\TareaBienvenida;
use Carbon\Carbon;
use Exception;
use Ikasgela\Gitea\GiteaClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    use FiltroUsuario;
    use PaginarUltima;
    use TareaBienvenida;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if ($request->has('filtro_etiquetas')) {
            if (request('filtro_etiquetas') == 'N') {
                session(['profesor_filtro_etiquetas' => '']);
                session(['tags_usuario' => []]);
            }
        }

        $organizations = Organization::orderBy('name')->get();
        $cursos = Curso::organizacionActual()->orderBy('nombre')->get();

        $request->validate([
            'organization_id' => 'numeric|integer',
        ]);

        if (request('organization_id') >= -1) {
            session(['filtrar_organization_actual' => request('organization_id')]);
        } elseif (empty(session('filtrar_organization_actual'))) {
            session(['filtrar_organization_actual' => setting_usuario('_organization_id')]);
        }

        if (session('filtrar_organization_actual') == -1 || empty(session('filtrar_organization_actual'))) {
            $users = User::query();
        } else {
            $users = Organization::find(session('filtrar_organization_actual'))->users();
        }

        if ($request->has('tag_usuario')) {
            session(['profesor_filtro_etiquetas' => 'S']);
            session()->push('tags_usuario', request('tag_usuario'));
        }

        if (!is_null(session('tags_usuario'))) {
            $users = $users->tags(session('tags_usuario'));
        }

        $users = $this->paginate_ultima($users, config('ikasgela.pagination_medium'));

        $ids = $users->getCollection()->pluck('id')->toArray();

        $etiquetas = [];
        foreach ($users as $usuario) {
            $etiquetas = array_merge($etiquetas, $usuario->etiquetas());
        }
        $etiquetas = array_unique($etiquetas);
        sort($etiquetas);

        return view('users.index', compact(['users', 'organizations', 'ids', 'cursos', 'etiquetas']));
    }

    public function create()
    {
        $roles_disponibles = Role::all();

        return view('users.create', compact(['roles_disponibles']));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => 'required',
            'email' => 'required|' . email_rule() . '|unique:users',
            'password' => 'required|string|min:8',
            'roles_seleccionados' => 'required',
        ]);

        // Generar el nombre de usuario a partir del email
        $nombre_usuario = User::generar_username(request('email'));

        // Crear el usuario de Laravel
        $user = User::create([
            'identifier' => $request->input('identifier'),
            'name' => $request->input('name'),
            'surname' => $request->input('surname'),
            'email' => $request->input('email'),
            'gravatar_email' => $request->input('gravatar_email'),
            'username' => $nombre_usuario,
            'password' => Hash::make(request('password')),
            'tutorial' => true,
            'last_active' => Carbon::now(),
        ]);

        $user->roles()->sync($request->input('roles_seleccionados'));

        $organization = Organization::where('slug', subdominio())->first();
        $user->organizations()->attach($organization);

        $user->markEmailAsVerified();

        // Crear el usuario de Gitea
        if (config('ikasgela.gitea_enabled')) {
            try {
                $nombre_completo = $user->full_name;
                GiteaClient::user($user->email, $nombre_usuario, $nombre_completo, request('password'));
            } catch (Exception $e) {
                Log::error('Gitea: Error al crear el usuario.', [
                    'username' => $nombre_usuario,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        return retornar();
    }

    public function edit(User $user)
    {
        $roles_disponibles = Role::all();

        $cursos_seleccionados = $user->cursos()->orderBy('nombre')->get();

        $curso_actual = !is_null($user->curso_actual()) ? $user->curso_actual()->id : null;

        $filtro = $user->cursos()->pluck('curso_id')->unique()->flatten()->toArray();
        $cursos_disponibles = Curso::whereNotIn('id', $filtro)->orderBy('nombre')->get();

        $organizations_seleccionados = $user->organizations()->orderBy('name')->get();

        $filtro = $user->organizations()->pluck('organization_id')->unique()->flatten()->toArray();
        $organizations_disponibles = Organization::whereNotIn('id', $filtro)->orderBy('name')->get();

        return view('users.edit', compact(['user', 'roles_disponibles',
            'cursos_disponibles', 'cursos_seleccionados', 'curso_actual',
            'organizations_disponibles', 'organizations_seleccionados',
        ]));
    }

    public function update(Request $request, User $user)
    {
        $this->validate($request, [
            'name' => 'required',
            'email' => 'required|' . email_rule(),
            'roles_seleccionados' => 'required',
        ]);

        $user->update([
            'identifier' => $request->input('identifier'),
            'name' => $request->input('name'),
            'surname' => $request->input('surname'),
            'email' => $request->input('email'),
            'gravatar_email' => $request->input('gravatar_email'),
            'username' => $request->input('username'),
            'last_active' => $request->input('last_active'),
            'blocked_date' => $request->input('blocked_date'),
            'max_simultaneas' => request('max_simultaneas'),
            'tags' => request('tags'),
            'baja_ansiedad' => $request->has('baja_ansiedad'),
        ]);

        $user->roles()->sync($request->input('roles_seleccionados'));

        $user->cursos()->sync($request->input('cursos_seleccionados'));

        $user->organizations()->sync($request->input('organizations_seleccionados'));

        setting()->setExtraColumns(['user_id' => $user->id]);

        // Solo fija o descarta curso_actual si el usuario sigue matriculado
        // en ese curso (R-USER-4/E3)
        $curso_id = $request->input('curso_id');
        $matriculado = !is_null($curso_id) && $user->cursos()->where('cursos.id', $curso_id)->exists();
        if ($matriculado) {
            setting(['curso_actual' => $curso_id]);
        } else {
            setting()->forget('curso_actual');
        }
        setting()->save();

        return retornar();
    }

    public function destroy(User $user)
    {
        BorrarUsuario::dispatch($user);

        return back();
    }

    public function manualActivation(Request $request)
    {
        $user = User::findOrFail(request('user_id'));

        $user->markEmailAsVerified();

        GiteaClient::unblock($user->email, $user->username);

        return back();
    }

    public function toggle_help()
    {
        $user = Auth::user();

        $user->tutorial = !$user->tutorial;
        $user->save();

        session(['tutorial' => $user->tutorial]);

        return back();
    }

    public function toggleBlocked(Request $request)
    {
        $user = User::findOrFail(request('user_id'));

        if ($user->isBlocked()) {
            $this->unblock($user);
        } else {
            $this->block($user);
        }

        return back();
    }

    private function unblock($user): void
    {
        GiteaClient::unblock($user->email, $user->username);
        $user->blocked_date = null;
        $user->save();
    }

    private function block($user): void
    {
        GiteaClient::block($user->email, $user->username);
        $user->blocked_date = now();
        $user->save();
    }

    public function matricular(Request $request)
    {
        $this->validate($request, [
            'usuarios_seleccionados' => 'required',
            'curso_id' => 'required',
        ]);

        $curso = Curso::findOrFail(request('curso_id'));

        foreach (request('usuarios_seleccionados') as $user_id) {

            $user = User::find($user_id);

            $curso->users()->syncWithoutDetaching($user);

            $user->addEtiqueta($curso->tags);
            $user->save();

            setting_usuario(['curso_actual' => $curso->id], $user);
            $user->clearCache();

            $this->asignarTareaBienvenida($curso, $user);
        }
    }

    public function bloquear_grupo(Request $request)
    {
        $this->validate($request, [
            'usuarios_seleccionados' => 'required',
        ]);

        foreach (request('usuarios_seleccionados') as $user_id) {
            $user = User::findOrFail($user_id);
            $this->block($user);
        }
    }

    public function desbloquear_grupo(Request $request)
    {
        $this->validate($request, [
            'usuarios_seleccionados' => 'required',
        ]);

        foreach (request('usuarios_seleccionados') as $user_id) {
            $user = User::findOrFail($user_id);
            $this->unblock($user);
        }
    }

    public function borrar_grupo(Request $request)
    {
        $this->validate($request, [
            'usuarios_seleccionados' => 'required',
        ]);

        foreach (request('usuarios_seleccionados') as $user_id) {
            $user = User::findOrFail($user_id);
            $this->destroy($user);
        }
    }

    public function etiquetar_grupo(Request $request)
    {
        $this->validate($request, [
            'usuarios_seleccionados' => 'required',
            'tags' => 'required',
        ]);

        foreach (request('usuarios_seleccionados') as $user_id) {
            $user = User::findOrFail($user_id);
            $user->addEtiqueta(request('tags'));
            $user->save();
        }
    }

    public function quitar_etiquetas_grupo(Request $request)
    {
        $this->validate($request, [
            'usuarios_seleccionados' => 'required',
            'tags' => 'required',
        ]);

        foreach (request('usuarios_seleccionados') as $user_id) {
            $user = User::findOrFail($user_id);
            $user->removeEtiqueta(request('tags'));
            $user->save();
        }
    }

    public function verificar_email_grupo(Request $request)
    {
        $this->validate($request, [
            'usuarios_seleccionados' => 'required',
        ]);

        foreach (request('usuarios_seleccionados') as $user_id) {
            $user = User::findOrFail($user_id);
            $user->markEmailAsVerified();
            GiteaClient::unblock($user->email, $user->username);
        }
    }

    public function acciones_grupo(Request $request)
    {
        $this->validate($request, [
            'action' => 'required|in:enroll,block,unblock,delete,tag,untag,verify',
        ]);

        switch (request('action')) {
            case 'enroll':
                $this->matricular($request);
                break;
            case 'block':
                $this->bloquear_grupo($request);
                break;
            case 'unblock':
                $this->desbloquear_grupo($request);
                break;
            case 'delete':
                $this->borrar_grupo($request);
                break;
            case 'tag':
                $this->etiquetar_grupo($request);
                break;
            case 'untag':
                $this->quitar_etiquetas_grupo($request);
                break;
            case 'verify':
                $this->verificar_email_grupo($request);
                break;
                // @codeCoverageIgnoreStart
            default:
                break;
                // @codeCoverageIgnoreEnd
        }

        return back();
    }

    public function password(User $user)
    {
        return view('users.password', compact(['user']));
    }

    public function updatePassword(Request $request, User $user)
    {
        $this->validate($request, [
            'password' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string|min:8',
        ]);

        $user->password = Hash::make($request->password);
        $user->save();

        // Cambiar la contraseña en Gitea
        if (config('ikasgela.gitea_enabled')) {
            GiteaClient::password($user->username, $request->password);
        }

        return back()->with('success', __('Password updated'));
    }

    public function limpiar_cache(User $user)
    {
        // Filtro por curso: un no-admin solo puede operar sobre usuarios de su curso
        // (si no, el filtro lo ignora y no hay efecto — spec gestion-de-usuarios E7)
        if (!$this->usuarioPerteneceAlCursoActual($user)) {
            return back();
        }

        $user->clearCache();

        return back();
    }
}

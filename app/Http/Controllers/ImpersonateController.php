<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Lab404\Impersonate\Services\ImpersonateManager;

/**
 * Override del controlador del paquete impersonate para que un destino
 * prohibido (admin, bloqueado o no verificado) responda 403 en vez de
 * redireccionar silenciosamente — ver autenticacion R-AUTH-12/E8.
 */
class ImpersonateController extends \Lab404\Impersonate\Controllers\ImpersonateController
{
    public function take(Request $request, $id, $guardName = null)
    {
        $guardName = $guardName ?? app(ImpersonateManager::class)->getDefaultSessionGuard();

        $userToImpersonate = app(ImpersonateManager::class)->findUserById($id, $guardName);

        if (!$userToImpersonate->canBeImpersonated()) {
            return abort(403);
        }

        return parent::take($request, $id, $guardName);
    }
}

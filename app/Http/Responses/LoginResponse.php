<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * Después del login: el superadmin va a su panel; dueños y barberos al de su barbería.
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        $home = $request->user()->isSuperadmin() ? route('admin.home') : route('panel.home');

        return $request->wantsJson()
            ? response()->json(['redirect' => $home])
            : redirect()->intended($home);
    }
}

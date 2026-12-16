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

        // Solo se vuelve a la URL pretendida si es del área del usuario:
        // así un dueño nunca cae en un 403 por haber abierto /admin antes.
        $intended = $request->session()->pull('url.intended');
        $target = $intended && ($intended === $home || str_starts_with($intended, $home.'/'))
            ? $intended
            : $home;

        return $request->wantsJson()
            ? response()->json(['redirect' => $target])
            : redirect()->to($target);
    }
}

<?php

namespace App\Http\Middleware;

use App\Services\CurrentBarbershop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel: la barbería actual es la del usuario logueado.
 * Corre antes de SubstituteBindings (ver bootstrap/app.php) para que los
 * modelos abiertos por URL ya se busquen filtrados por barbería.
 */
class SetCurrentBarbershop
{
    public function __construct(private CurrentBarbershop $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->current->has() && $user = $request->user()) {
            $this->current->set($user->barbershop_id);
        }

        return $next($request);
    }
}

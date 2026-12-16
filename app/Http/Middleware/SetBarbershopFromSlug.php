<?php

namespace App\Http\Middleware;

use App\Models\Barbershop;
use App\Services\CurrentBarbershop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sitio público: la barbería actual es la del {slug} de la URL.
 * Slug inexistente → 404. Barbería suspendida → 404 por ahora
 * (la página "no disponible" llega con HU-20).
 */
class SetBarbershopFromSlug
{
    public function __construct(private CurrentBarbershop $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $barbershop = Barbershop::where('slug', (string) $request->route('slug'))
            ->where('is_active', true)
            ->firstOrFail();

        $this->current->set($barbershop->id);
        $request->attributes->set('barbershop', $barbershop);

        return $next($request);
    }
}

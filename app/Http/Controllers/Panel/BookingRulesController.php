<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\UpdateBookingRulesRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Reglas de reserva de la barbería (HU-06). Las usan la reserva (HU-11/13)
 * y la cancelación (HU-14). Siempre la barbería del usuario logueado.
 */
class BookingRulesController extends Controller
{
    public function edit(Request $request): View
    {
        $barbershop = $request->user()->barbershop;

        Gate::authorize('update', $barbershop);

        return view('panel.settings.rules', [
            'barbershop' => $barbershop,
            'options' => config('barberia.booking_rules'),
        ]);
    }

    public function update(UpdateBookingRulesRequest $request): RedirectResponse
    {
        $request->user()->barbershop->update(
            $request->safe()->only(UpdateBookingRulesRequest::FIELDS),
        );

        return redirect()->route('panel.settings.rules')->with('status', 'Listo, guardamos las reglas de reserva.');
    }
}

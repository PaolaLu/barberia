<?php

namespace App\Http\Controllers\Panel;

use App\Actions\UpdateBarbershopSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\UpdateBarbershopSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Datos de la barbería (HU-05). Siempre se edita la barbería del usuario
 * logueado: no hay ID en la URL, así que no se puede tocar la de otro.
 */
class BarbershopSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $barbershop = $request->user()->barbershop;

        Gate::authorize('update', $barbershop);

        return view('panel.settings', compact('barbershop'));
    }

    public function update(UpdateBarbershopSettingsRequest $request, UpdateBarbershopSettings $updateSettings): RedirectResponse
    {
        $updateSettings->handle(
            $request->user()->barbershop,
            $request->safe()->only(UpdateBarbershopSettingsRequest::FIELDS),
            $request->file('logo'),
            $request->file('cover'),
            $request->boolean('remove_logo'),
            $request->boolean('remove_cover'),
        );

        return redirect()->route('panel.settings')->with('status', 'Listo, guardamos los datos de tu barbería.');
    }
}

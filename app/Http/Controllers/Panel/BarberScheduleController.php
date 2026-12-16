<?php

namespace App\Http\Controllers\Panel;

use App\Actions\SaveBarberSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\BarberScheduleRequest;
use App\Models\Barber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Horario semanal (HU-09). El dueño edita el de cualquier barbero de su
 * barbería; el barbero solo ve el suyo en "Mi horario".
 */
class BarberScheduleController extends Controller
{
    public function edit(Barber $barber): View
    {
        Gate::authorize('update', $barber);

        return view('panel.barbers.schedule', ['barber' => $barber->load('schedules')]);
    }

    public function update(BarberScheduleRequest $request, Barber $barber, SaveBarberSchedule $saveSchedule): RedirectResponse
    {
        $saveSchedule->handle($barber, $request->week());

        return redirect()->route('panel.barbers.index')->with('status', "Guardamos el horario de «{$barber->name}».");
    }

    public function mine(Request $request): View
    {
        $barber = $request->user()->barberProfile?->load('schedules');

        return view('panel.my-schedule', ['barber' => $barber]);
    }
}

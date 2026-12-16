<?php

namespace App\Http\Controllers\Panel;

use App\Actions\AddOwnerAsBarber;
use App\Actions\MoveInOrder;
use App\Actions\SaveBarber;
use App\Actions\SendInvitation;
use App\Actions\ToggleBarberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\BarberRequest;
use App\Models\Barber;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Barberos de la barbería (HU-08). Un barbero de otra barbería ni siquiera
 * se encuentra (global scope → 404); la Policy lo confirma.
 */
class BarberController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Barber::class);

        return view('panel.barbers.index', [
            'barbers' => Barber::with(['user', 'services'])->withCount('schedules')->ordered()->get(),
            'ownerIsBarber' => Barber::where('user_id', $request->user()->id)->exists(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Barber::class);

        return $this->form(new Barber);
    }

    public function store(BarberRequest $request, SaveBarber $saveBarber): RedirectResponse
    {
        $barber = $saveBarber->handle(new Barber, $request->validated(), $request->file('photo'));

        $message = $barber->user_id
            ? "Barbero «{$barber->name}» creado. Le mandamos a {$request->validated('email')} el email para crear su contraseña."
            : "Barbero «{$barber->name}» creado.";

        return redirect()->route('panel.barbers.index')->with('status', $message);
    }

    public function edit(Barber $barber): View
    {
        Gate::authorize('update', $barber);

        return $this->form($barber->load(['user', 'services']));
    }

    public function update(BarberRequest $request, Barber $barber, SaveBarber $saveBarber): RedirectResponse
    {
        $hadUser = $barber->user_id !== null;

        $saveBarber->handle($barber, $request->validated(), $request->file('photo'), $request->boolean('remove_photo'));

        $message = ! $hadUser && $barber->user_id
            ? "Guardamos «{$barber->name}» y le mandamos el email para crear su contraseña."
            : "Guardamos «{$barber->name}».";

        return redirect()->route('panel.barbers.index')->with('status', $message);
    }

    public function addMe(Request $request, AddOwnerAsBarber $addOwnerAsBarber): RedirectResponse
    {
        Gate::authorize('create', Barber::class);

        $barber = $addOwnerAsBarber->handle($request->user());

        if (! $barber) {
            return redirect()->route('panel.barbers.index')->with('status', 'Ya tenés tu ficha de barbero.');
        }

        return redirect()->route('panel.barbers.edit', $barber)
            ->with('status', 'Listo, ya figurás como barbero. Revisá tus servicios y subí tu foto.');
    }

    public function toggleStatus(Barber $barber, ToggleBarberStatus $toggle): RedirectResponse
    {
        Gate::authorize('update', $barber);

        $toggle->handle($barber->load('user'));

        $message = match (true) {
            $barber->is_active => "«{$barber->name}» está activo de nuevo.",
            $barber->user_id && ! $barber->isOwner() => "«{$barber->name}» quedó inactivo: no se ofrece en la reserva y no puede entrar al panel.",
            default => "«{$barber->name}» quedó inactivo: no se ofrece en la reserva.",
        };

        return back()->with('status', $message);
    }

    public function move(Request $request, Barber $barber, MoveInOrder $moveInOrder): RedirectResponse
    {
        Gate::authorize('update', $barber);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        $moveInOrder->handle($barber, $direction);

        return back();
    }

    public function resendInvitation(Barber $barber, SendInvitation $sendInvitation): RedirectResponse
    {
        Gate::authorize('update', $barber);

        abort_unless($barber->load('user')->hasPendingInvitation(), 404);

        $sendInvitation->handle($barber->user);

        return back()->with('status', "Le reenviamos la invitación a {$barber->user->email}.");
    }

    private function form(Barber $barber): View
    {
        return view('panel.barbers.form', [
            'barber' => $barber,
            'services' => Service::ordered()->get(),
        ]);
    }
}

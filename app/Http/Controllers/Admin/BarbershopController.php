<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CreateBarbershopWithOwner;
use App\Actions\SendOwnerInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBarbershopRequest;
use App\Models\Barbershop;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Panel del superadmin: listado, alta (HU-03) y suspender / reactivar (HU-04).
 * Las rutas ya exigen rol superadmin.
 */
class BarbershopController extends Controller
{
    public function index(): View
    {
        $barbershops = Barbershop::with('owner')->latest()->latest('id')->paginate(20);

        return view('admin.barbershops.index', compact('barbershops'));
    }

    public function create(): View
    {
        return view('admin.barbershops.create');
    }

    public function store(StoreBarbershopRequest $request, CreateBarbershopWithOwner $createBarbershop): RedirectResponse
    {
        $barbershop = $createBarbershop->handle($request->validated());

        return redirect()->route('admin.home')->with(
            'status',
            "Barbería «{$barbershop->name}» creada. Le mandamos a {$request->validated('owner_email')} el email para crear su contraseña.",
        );
    }

    public function toggleStatus(Barbershop $barbershop): RedirectResponse
    {
        $barbershop->update(['is_active' => ! $barbershop->is_active]);

        $message = $barbershop->is_active
            ? "«{$barbershop->name}» está activa de nuevo."
            : "«{$barbershop->name}» quedó suspendida: sus usuarios ya no pueden entrar.";

        return back()->with('status', $message);
    }

    public function resendInvitation(Barbershop $barbershop, SendOwnerInvitation $sendInvitation): RedirectResponse
    {
        $owner = $barbershop->owner;

        // Solo para dueños que todavía no crearon su contraseña.
        abort_if(! $owner || $owner->email_verified_at, 404);

        $sendInvitation->handle($owner);

        return back()->with('status', "Le reenviamos la invitación a {$owner->email}.");
    }
}

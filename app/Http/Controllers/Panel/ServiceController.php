<?php

namespace App\Http\Controllers\Panel;

use App\Actions\CreateService;
use App\Actions\MoveService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Servicios de la barbería (HU-07). El global scope hace que un servicio de
 * otra barbería ni siquiera se encuentre (404); la Policy lo confirma.
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Service::class);

        return view('panel.services.index', ['services' => Service::ordered()->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Service::class);

        return view('panel.services.form', ['service' => new Service(['duration_minutes' => 30])]);
    }

    public function store(ServiceRequest $request, CreateService $createService): RedirectResponse
    {
        $service = $createService->handle($request->validated());

        return redirect()->route('panel.services.index')->with('status', "Servicio «{$service->name}» creado.");
    }

    public function edit(Service $service): View
    {
        Gate::authorize('update', $service);

        return view('panel.services.form', compact('service'));
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        return redirect()->route('panel.services.index')->with('status', "Guardamos «{$service->name}».");
    }

    public function toggleStatus(Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('status', $service->is_active
            ? "«{$service->name}» está activo de nuevo."
            : "«{$service->name}» quedó inactivo: tus clientes ya no lo ven.");
    }

    public function move(Request $request, Service $service, MoveService $moveService): RedirectResponse
    {
        Gate::authorize('update', $service);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        $moveService->handle($service, $direction);

        return back();
    }
}

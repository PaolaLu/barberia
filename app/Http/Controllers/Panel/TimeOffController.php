<?php

namespace App\Http\Controllers\Panel;

use App\Actions\FindAffectedAppointments;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\TimeOffRequest;
use App\Models\Barber;
use App\Models\TimeOff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Bloqueos de agenda (HU-10). El dueño ve y gestiona todos; el barbero ve
 * los suyos y los de toda la barbería (feriados), y gestiona solo los suyos.
 */
class TimeOffController extends Controller
{
    public const PAST_LIMIT = 20;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TimeOff::class);

        $showPast = $request->boolean('pasados');
        $query = $this->visibleTo($request)->with('barber');
        $query = $showPast ? $query->past()->limit(self::PAST_LIMIT) : $query->upcoming();

        return view('panel.time-offs.index', [
            'timeOffs' => $query->get(),
            'showPast' => $showPast,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', TimeOff::class);

        $isOwner = $request->user()->hasRole(UserRole::Owner);

        return view('panel.time-offs.create', [
            'isOwner' => $isOwner,
            'barbers' => $isOwner ? Barber::ordered()->get() : collect(),
        ]);
    }

    public function store(TimeOffRequest $request, FindAffectedAppointments $findAffected): RedirectResponse
    {
        [$start, $end] = $request->period();

        $timeOff = new TimeOff(['reason' => $request->validated('reason')]);
        $timeOff->forceFill([
            'barber_id' => $request->validated('barber_id'),
            'starts_at' => $start,
            'ends_at' => $end,
        ])->save();

        $affected = $findAffected->handle($timeOff->load('barber'));

        return redirect()->route('panel.time-offs.index')
            ->with('status', "Listo, bloqueamos a {$this->who($timeOff)}: {$timeOff->period_label}.")
            ->with('affected', $affected->all());
    }

    public function destroy(TimeOff $timeOff): RedirectResponse
    {
        Gate::authorize('delete', $timeOff);

        $timeOff->delete();

        return back()->with('status', 'Bloqueo borrado.');
    }

    /** @return Builder<TimeOff> */
    private function visibleTo(Request $request): Builder
    {
        $user = $request->user();

        if ($user->hasRole(UserRole::Owner)) {
            return TimeOff::query();
        }

        $barberId = $user->barberProfile?->id;

        return TimeOff::where(fn ($q) => $q->whereNull('barber_id')->when($barberId, fn ($q) => $q->orWhere('barber_id', $barberId)));
    }

    private function who(TimeOff $timeOff): string
    {
        return $timeOff->isForWholeBarbershop() ? 'toda la barbería' : $timeOff->barber->name;
    }
}

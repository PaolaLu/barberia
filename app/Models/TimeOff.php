<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBarbershop;
use App\Models\Scopes\BarbershopScope;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bloqueo de agenda (HU-10, D-31): de un barbero o de toda la barbería
 * (barber_id null). Intervalo [starts_at, ends_at): el fin no cuenta.
 * Un bloqueo de día completo va de las 00:00 del primer día a las 00:00
 * del día siguiente al último.
 */
#[Fillable(['reason'])]
class TimeOff extends Model
{
    use BelongsToBarbershop;

    private const WEEKDAYS = [1 => 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class)->withoutGlobalScope(BarbershopScope::class);
    }

    /** En curso o por venir. @param  Builder<TimeOff>  $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('ends_at', '>', now())->orderBy('starts_at')->orderBy('id');
    }

    /** Ya terminados, el más reciente primero. @param  Builder<TimeOff>  $query */
    public function scopePast(Builder $query): void
    {
        $query->where('ends_at', '<=', now())->orderByDesc('starts_at')->orderByDesc('id');
    }

    public function isForWholeBarbershop(): bool
    {
        return $this->barber_id === null;
    }

    public function isAllDay(): bool
    {
        return $this->starts_at->format('H:i') === '00:00' && $this->ends_at->format('H:i') === '00:00';
    }

    public function isCurrent(): bool
    {
        return $this->starts_at->lte(now()) && $this->ends_at->gt(now());
    }

    /** A quién afecta: "Toda la barbería" o el nombre del barbero. */
    protected function whoLabel(): Attribute
    {
        return Attribute::get(fn () => $this->barber?->name ?? 'Toda la barbería');
    }

    /** Ej.: "Del lun 10/1 al vie 20/1 · Todo el día" o "Mar 14/1, 15:00 a 17:00". */
    protected function periodLabel(): Attribute
    {
        return Attribute::get(function () {
            $start = $this->starts_at;

            if ($this->isAllDay()) {
                $last = $this->ends_at->copy()->subDay();

                return $start->isSameDay($last)
                    ? ucfirst($this->day($start)).' · Todo el día'
                    : 'Del '.$this->day($start).' al '.$this->day($last).' · Todo el día';
            }

            $end = $this->ends_at;

            return $start->isSameDay($end)
                ? ucfirst($this->day($start)).', '.$start->format('H:i').' a '.$end->format('H:i')
                : 'Del '.$this->day($start).' '.$start->format('H:i').' al '.$this->day($end).' '.$end->format('H:i');
        });
    }

    /** "lun 10/1", con el año solo si no es el actual. */
    private function day(CarbonInterface $date): string
    {
        $label = self::WEEKDAYS[$date->dayOfWeekIso].' '.$date->format('j/n');

        return $date->year === now()->year ? $label : $label.'/'.$date->year;
    }
}

<?php

namespace App\Http\Requests\Panel;

use App\Enums\UserRole;
use App\Models\TimeOff;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Nuevo bloqueo (HU-10, D-31). Día completo (fechas) o por horas (fecha y
 * hora de inicio y de fin, puede abarcar varios días).
 */
class TimeOffRequest extends FormRequest
{
    public const MAX_DAYS = 366;

    public function authorize(): bool
    {
        return $this->user()->can('create', TimeOff::class);
    }

    public function isOwner(): bool
    {
        return $this->user()->hasRole(UserRole::Owner);
    }

    protected function prepareForValidation(): void
    {
        // El barbero siempre bloquea su propia agenda, mande lo que mande.
        $barberId = $this->isOwner()
            ? ($this->input('barber_id') ?: null)
            : $this->user()->barberProfile?->id;

        $this->merge([
            'barber_id' => $barberId,
            'all_day' => $this->boolean('all_day'),
            'reason' => trim((string) $this->input('reason')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'barber_id' => ['nullable', 'integer', Rule::exists('barbers', 'id')->where('barbershop_id', $this->user()->barbershop_id)],
            'all_day' => ['boolean'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'start_time' => ['exclude_if:all_day,true', 'required', 'date_format:H:i'],
            'end_time' => ['exclude_if:all_day,true', 'required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! $this->boolean('all_day') && ((int) substr($this->input('start_time'), 3) % 5 || (int) substr($this->input('end_time'), 3) % 5)) {
                $validator->errors()->add('start_time', 'Usá minutos de a 5 (por ejemplo 9:05 o 9:10).');

                return;
            }

            [$start, $end] = $this->period();

            if ($start->gte($end)) {
                $validator->errors()->add('end_time', 'El inicio tiene que ser antes del fin.');
            } elseif ($end->lte(now())) {
                $validator->errors()->add('end_date', 'Ese período ya pasó. Elegí una fecha de hoy en adelante.');
            } elseif ($start->diffInDays($end) > self::MAX_DAYS) {
                $validator->errors()->add('end_date', 'Un bloqueo puede durar hasta un año.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'barber_id.exists' => 'Elegí un barbero de la lista.',
            'start_date.required' => 'Elegí desde qué día.',
            'end_date.required' => 'Elegí hasta qué día.',
            'end_date.after_or_equal' => 'El día de fin no puede ser antes del de inicio.',
            'start_time.required' => 'Elegí desde qué hora (o marcá "Todo el día").',
            'end_time.required' => 'Elegí hasta qué hora (o marcá "Todo el día").',
            'start_date.date_format' => 'La fecha no es válida.',
            'end_date.date_format' => 'La fecha no es válida.',
            'start_time.date_format' => 'La hora no es válida.',
            'end_time.date_format' => 'La hora no es válida.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['reason' => 'motivo'];
    }

    /**
     * Inicio y fin del bloqueo: [inicio, fin). Día completo = hasta las 00:00 del día siguiente.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function period(): array
    {
        if ($this->boolean('all_day')) {
            return [
                CarbonImmutable::parse($this->input('start_date'))->startOfDay(),
                CarbonImmutable::parse($this->input('end_date'))->startOfDay()->addDay(),
            ];
        }

        return [
            CarbonImmutable::parse($this->input('start_date').' '.$this->input('start_time')),
            CarbonImmutable::parse($this->input('end_date').' '.$this->input('end_time')),
        ];
    }
}

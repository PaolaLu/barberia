<?php

namespace App\Http\Requests\Panel;

use App\Models\Barber;
use App\Models\BarberSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Horario semanal de un barbero (HU-09, D-30). Llega la semana completa:
 * days[1..7][active] y days[d][slots][i][start|end] en HH:MM.
 */
class BarberScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $barber = $this->route('barber');

        return $barber instanceof Barber && $this->user()->can('update', $barber);
    }

    /** Siempre los 7 días; un día que no atiende no lleva tramos y se ignoran las filas vacías. */
    protected function prepareForValidation(): void
    {
        $input = (array) $this->input('days', []);
        $days = [];

        foreach (array_keys(BarberSchedule::DAYS) as $day) {
            $raw = (array) ($input[$day] ?? []);
            $active = filter_var($raw['active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $slots = [];

            foreach ($active ? (array) ($raw['slots'] ?? []) : [] as $slot) {
                $start = $this->time($slot['start'] ?? null);
                $end = $this->time($slot['end'] ?? null);

                if ($start !== null || $end !== null) {
                    $slots[] = ['start' => $start, 'end' => $end];
                }
            }

            $days[$day] = ['active' => $active, 'slots' => $slots];
        }

        $this->merge(['days' => $days]);
    }

    private function time(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        // Algunos navegadores mandan HH:MM:SS.
        if (preg_match('/^\d{2}:\d{2}:00$/', $value)) {
            $value = substr($value, 0, 5);
        }

        return $value === '' ? null : $value;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'days' => ['required', 'array'],
            'days.*.active' => ['boolean'],
            'days.*.slots' => ['array', 'max:'.BarberSchedule::MAX_SLOTS],
            'days.*.slots.*.start' => ['required', 'date_format:H:i'],
            'days.*.slots.*.end' => ['required', 'date_format:H:i'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return; // primero que corrija el formato
            }

            foreach ($this->input('days') as $day => ['active' => $active, 'slots' => $slots]) {
                $this->checkDay($validator, $day, $active, $slots);
            }
        }];
    }

    /** @param  array<int, array{start: string, end: string}>  $slots */
    private function checkDay(Validator $validator, int $day, bool $active, array $slots): void
    {
        $name = BarberSchedule::DAYS[$day];

        if ($active && $slots === []) {
            $validator->errors()->add("days.$day", "$name: cargá al menos un horario o marcá que no atiende.");

            return;
        }

        $valid = true;

        foreach ($slots as $i => $slot) {
            $label = "$name, tramo ".($i + 1);

            if ((int) substr($slot['start'], 3) % 5 || (int) substr($slot['end'], 3) % 5) {
                $validator->errors()->add("days.$day.slots.$i.start", "$label: usá minutos de a 5 (por ejemplo 9:05 o 9:10).");
                $valid = false;
            } elseif ($slot['start'] >= $slot['end']) {
                $validator->errors()->add("days.$day.slots.$i.end", "$label: el inicio tiene que ser antes del fin.");
                $valid = false;
            }
        }

        if (! $valid) {
            return;
        }

        // Superposición: ordenados por inicio, uno choca con el anterior si empieza antes de que termine.
        // Si uno termina 13:00 y el otro empieza 13:00, no chocan.
        $ordered = collect($slots)->map(fn ($slot, $i) => $slot + ['n' => $i + 1])->sortBy('start')->values();

        foreach ($ordered as $k => $slot) {
            $previous = $ordered[$k - 1] ?? null;

            if ($previous && $slot['start'] < $previous['end']) {
                [$a, $b] = [min($previous['n'], $slot['n']), max($previous['n'], $slot['n'])];
                $validator->errors()->add("days.$day", "$name: los tramos $a y $b se superponen.");

                return;
            }
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'days.*.slots.max' => ':attribute: hasta '.BarberSchedule::MAX_SLOTS.' tramos por día.',
            'days.*.slots.*.start.required' => ':attribute: completá desde qué hora.',
            'days.*.slots.*.end.required' => ':attribute: completá hasta qué hora.',
            'days.*.slots.*.start.date_format' => ':attribute: la hora de inicio no es válida.',
            'days.*.slots.*.end.date_format' => ':attribute: la hora de fin no es válida.',
        ];
    }

    /** "Lunes" para el día y "Lunes, tramo 2" para cada tramo. */
    public function attributes(): array
    {
        $attributes = [];

        foreach ((array) $this->input('days') as $day => $data) {
            $name = BarberSchedule::DAYS[$day] ?? (string) $day;
            $attributes["days.$day.slots"] = $name;

            foreach (array_keys($data['slots'] ?? []) as $i) {
                $attributes["days.$day.slots.$i.start"] = $attributes["days.$day.slots.$i.end"] = "$name, tramo ".($i + 1);
            }
        }

        return $attributes;
    }

    /**
     * La semana validada: solo los días que atiende, con sus tramos ordenados.
     *
     * @return array<int, array<int, array{start: string, end: string}>>
     */
    public function week(): array
    {
        return collect($this->input('days'))
            ->filter(fn ($data) => $data['active'])
            ->map(fn ($data) => collect($data['slots'])->sortBy('start')->values()->all())
            ->all();
    }
}

<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingRulesRequest extends FormRequest
{
    public const FIELDS = [
        'min_advance_minutes', 'max_advance_days', 'cancel_limit_minutes',
        'max_future_bookings_per_phone', 'slot_interval_minutes',
    ];

    public function authorize(): bool
    {
        $barbershop = $this->user()?->barbershop;

        return $barbershop !== null && $this->user()->can('update', $barbershop);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $options = config('barberia.booking_rules');
        $in = fn (string $key) => ['required', 'integer', Rule::in(array_keys($options[$key]))];
        $between = fn (string $key) => ['required', 'integer', 'between:'.$options[$key]['min'].','.$options[$key]['max']];

        return [
            'min_advance_minutes' => $in('min_advance_minutes'),
            'max_advance_days' => $between('max_advance_days'),
            'cancel_limit_minutes' => $in('cancel_limit_minutes'),
            'max_future_bookings_per_phone' => $between('max_future_bookings_per_phone'),
            'slot_interval_minutes' => $in('slot_interval_minutes'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'min_advance_minutes.in' => 'Elegí una de las opciones de anticipación mínima.',
            'cancel_limit_minutes.in' => 'Elegí una de las opciones del límite para cancelar.',
            'slot_interval_minutes.in' => 'Elegí uno de los intervalos de la lista.',
            'max_advance_days.between' => 'Elegí entre :min y :max días.',
            'max_future_bookings_per_phone.between' => 'Elegí entre :min y :max turnos.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'min_advance_minutes' => 'anticipación mínima',
            'max_advance_days' => 'días para reservar',
            'cancel_limit_minutes' => 'límite para cancelar',
            'max_future_bookings_per_phone' => 'turnos por WhatsApp',
            'slot_interval_minutes' => 'intervalo de turnos',
        ];
    }
}

<?php

namespace App\Http\Requests\Panel;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta y edición de un servicio (HU-07). */
class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = $this->route('service');

        return $service instanceof Service
            ? $this->user()->can('update', $service)
            : $this->user()->can('create', Service::class);
    }

    protected function prepareForValidation(): void
    {
        // Precio en pesos enteros: se aceptan "12500", "$ 12500" o "12.500".
        // El punto solo cuenta como separador de miles (grupos de 3 dígitos):
        // "12500.5" no se convierte en 125005, da error.
        $price = str_replace(['$', ' '], '', trim((string) $this->input('price')));
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $price)) {
            $price = str_replace('.', '', $price);
        }

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'description' => trim((string) $this->input('description')) ?: null,
            'price' => $price,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $service = $this->route('service');

        return [
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('services', 'name')
                    ->where('barbershop_id', $this->user()->barbershop_id)
                    ->ignore($service instanceof Service ? $service->id : null),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'between:15,240', 'multiple_of:5'],
            'price' => ['required', 'integer', 'between:0,9999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Ya tenés un servicio con ese nombre.',
            'duration_minutes.between' => 'La duración tiene que ser entre 15 y 240 minutos.',
            'duration_minutes.multiple_of' => 'Usá minutos de a 5 (15, 20, 25, 30…).',
            'price.integer' => 'Escribí el precio en pesos, sin centavos.',
            'price.between' => 'El precio tiene que ser entre $ 0 y $ 9.999.999.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'duration_minutes' => 'duración',
            'price' => 'precio',
        ];
    }
}

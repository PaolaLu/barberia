<?php

namespace App\Http\Requests\Panel;

use App\Models\Barber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Alta y edición de un barbero (HU-08). */
class BarberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $barber = $this->barber();

        return $barber
            ? $this->user()->can('update', $barber)
            : $this->user()->can('create', Barber::class);
    }

    private function barber(): ?Barber
    {
        $barber = $this->route('barber');

        return $barber instanceof Barber ? $barber : null;
    }

    /** El email solo se carga si el barbero todavía no tiene usuario (D-29: no se cambia). */
    public function canSetEmail(): bool
    {
        return $this->barber()?->user_id === null;
    }

    protected function prepareForValidation(): void
    {
        $email = Str::lower(trim((string) $this->input('email')));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'bio' => trim((string) $this->input('bio')) ?: null,
            'email' => $this->canSetEmail() && $email !== '' ? $email : null,
            'services' => array_values(array_filter((array) $this->input('services', []))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $barber = $this->barber();
        $mustHaveServices = $barber === null || $barber->is_active;

        return [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'bio' => ['nullable', 'string', 'max:255'],
            'services' => [$mustHaveServices ? 'required' : 'nullable', 'array'],
            // Solo servicios de la propia barbería.
            'services.*' => ['integer', Rule::exists('services', 'id')->where('barbershop_id', $this->user()->barbershop_id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'Ya existe un usuario con ese email.',
            'services.required' => 'Marcá al menos un servicio que haga.',
            'services.*.exists' => 'Uno de los servicios no es válido.',
            'photo.image' => 'La foto tiene que ser una imagen JPG, PNG o WebP.',
            'photo.mimes' => 'La foto tiene que ser una imagen JPG, PNG o WebP.',
            'photo.max' => 'La foto puede pesar hasta 2 MB.',
            'photo.dimensions' => 'La foto es demasiado grande (máximo 6000 × 6000 píxeles).',
            'photo.uploaded' => 'No se pudo subir la foto. Probá con una imagen de hasta 2 MB.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'bio' => 'presentación',
            'services' => 'servicios',
        ];
    }
}

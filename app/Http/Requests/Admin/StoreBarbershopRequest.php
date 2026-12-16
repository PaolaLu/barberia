<?php

namespace App\Http\Requests\Admin;

use App\Models\Barbershop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreBarbershopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    /**
     * Si la dirección web viene vacía, se arma sola desde el nombre (sin repetir).
     * Si la escribió el superadmin, se respeta y se valida tal cual.
     */
    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));
        $slug = Str::lower(trim((string) $this->input('slug')));

        $this->merge([
            'name' => $name,
            'slug' => $slug === '' && $name !== '' ? Barbershop::uniqueSlugFrom($name) : $slug,
            'owner_name' => trim((string) $this->input('owner_name')),
            'owner_email' => Str::lower(trim((string) $this->input('owner_email'))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required', 'string', 'max:60',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(config('barberia.reserved_slugs', [])),
                Rule::unique('barbershops', 'slug'),
            ],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'owner_name' => ['required', 'string', 'max:100'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Usá solo letras minúsculas, números y guiones (sin espacios ni acentos).',
            'slug.not_in' => 'Esa dirección web está reservada por el sistema. Elegí otra.',
            'slug.unique' => 'Esa dirección web ya la usa otra barbería.',
            'primary_color.required' => 'Elegí un color.',
            'primary_color.regex' => 'Elegí un color válido.',
            'owner_email.unique' => 'Ya existe un usuario con ese email.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre de la barbería',
            'slug' => 'dirección web',
            'primary_color' => 'color',
            'owner_name' => 'nombre del dueño',
            'owner_email' => 'email del dueño',
        ];
    }
}

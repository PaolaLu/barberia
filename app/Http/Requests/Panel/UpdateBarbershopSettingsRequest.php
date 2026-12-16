<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateBarbershopSettingsRequest extends FormRequest
{
    /** Campos de texto que el dueño puede editar. El slug y el estado NO están. */
    public const FIELDS = [
        'name', 'phone', 'whatsapp', 'email', 'address', 'city',
        'maps_url', 'instagram_url', 'facebook_url', 'description',
        'opening_hours_text', 'primary_color',
    ];

    public function authorize(): bool
    {
        $barbershop = $this->user()?->barbershop;

        return $barbershop !== null && $this->user()->can('update', $barbershop);
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $key) => ($value = trim((string) $this->input($key))) === '' ? null : $value;

        // WhatsApp: se aceptan espacios, guiones, paréntesis y "+"; se guarda solo con números (para wa.me).
        $whatsapp = $clean('whatsapp');
        $whatsapp = $whatsapp === null ? null : preg_replace('/[\s\-()+]/', '', $whatsapp);

        // Instagram: "@usuario" o "usuario" se convierte en link.
        $instagram = $clean('instagram_url');
        if ($instagram !== null && ! Str::startsWith($instagram, ['http://', 'https://'])) {
            $instagram = 'https://instagram.com/'.ltrim($instagram, '@');
        }

        // Horarios: un renglón por línea, sin renglones vacíos.
        $hours = collect(preg_split('/\R/', (string) $this->input('opening_hours_text')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        $this->merge([
            'name' => $clean('name'),
            'phone' => $clean('phone'),
            'whatsapp' => $whatsapp,
            'email' => ($email = $clean('email')) ? Str::lower($email) : null,
            'address' => $clean('address'),
            'city' => $clean('city'),
            'maps_url' => $clean('maps_url'),
            'instagram_url' => $instagram,
            'facebook_url' => $clean('facebook_url'),
            'description' => $clean('description'),
            'opening_hours_text' => $hours ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'];

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'whatsapp' => ['nullable', 'regex:/^[0-9]{10,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:80'],
            'maps_url' => ['nullable', 'url:https', 'max:500'],
            'instagram_url' => ['nullable', 'url:https', 'max:255'],
            'facebook_url' => ['nullable', 'url:https', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'opening_hours_text' => ['nullable', 'array', 'max:10'],
            'opening_hours_text.*' => ['string', 'max:100'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => $image,
            'cover' => $image,
            'remove_logo' => ['nullable', 'boolean'],
            'remove_cover' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $link = 'Pegá un link completo que empiece con https://';

        return [
            'phone.regex' => 'El teléfono solo puede tener números, espacios, guiones y "+".',
            'whatsapp.regex' => 'Escribí el WhatsApp con código de país y solo números, ej. 5491122334455.',
            'maps_url.url' => $link,
            'instagram_url.url' => $link,
            'facebook_url.url' => $link,
            'opening_hours_text.max' => 'Hasta 10 renglones de horarios.',
            'opening_hours_text.*.max' => 'Cada renglón de horarios puede tener hasta 100 caracteres.',
            'primary_color.required' => 'Elegí un color.',
            'primary_color.regex' => 'Elegí un color válido.',
            'logo.image' => 'El logo tiene que ser una imagen JPG, PNG o WebP.',
            'logo.mimes' => 'El logo tiene que ser una imagen JPG, PNG o WebP.',
            'logo.max' => 'El logo puede pesar hasta 2 MB.',
            'logo.dimensions' => 'El logo es demasiado grande (máximo 6000 × 6000 píxeles).',
            'cover.image' => 'La portada tiene que ser una imagen JPG, PNG o WebP.',
            'cover.mimes' => 'La portada tiene que ser una imagen JPG, PNG o WebP.',
            'cover.max' => 'La portada puede pesar hasta 2 MB.',
            'cover.dimensions' => 'La portada es demasiado grande (máximo 6000 × 6000 píxeles).',
            'logo.uploaded' => 'No se pudo subir el logo. Probá con una imagen de hasta 2 MB.',
            'cover.uploaded' => 'No se pudo subir la portada. Probá con una imagen de hasta 2 MB.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre de la barbería',
            'address' => 'dirección',
            'city' => 'ciudad',
            'description' => 'descripción',
            'primary_color' => 'color',
        ];
    }
}

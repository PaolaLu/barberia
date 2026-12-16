<?php

namespace Tests\Feature\Panel;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BarbershopSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->owner = User::factory()->owner()->create();
    }

    /** @return array<string, mixed> */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Barbería El Tano',
            'phone' => '011 4321-5678',
            'whatsapp' => '+54 9 11 2233-4455',
            'email' => 'Hola@ElTano.example',
            'address' => 'Av. Corrientes 1234',
            'city' => 'CABA',
            'maps_url' => 'https://maps.google.com/?q=Corrientes+1234',
            'instagram_url' => '@barberiaeltano',
            'facebook_url' => 'https://facebook.com/barberiaeltano',
            'description' => 'Cortes clásicos y modernos.',
            'opening_hours_text' => "Lun a Vie: 10 a 20 h\n\n  Sáb: 9 a 14 h  \n",
            'primary_color' => '#1E40AF',
        ], $overrides);
    }

    private function save(array $data, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->owner)->put(route('panel.settings.update'), $data);
    }

    public function test_owner_sees_the_settings_form(): void
    {
        $this->actingAs($this->owner)->get(route('panel.settings'))
            ->assertOk()
            ->assertSee('Configuración')
            ->assertSee('Reglas de reserva')
            ->assertSee(url('/'.$this->owner->barbershop->slug))
            ->assertSee('Para cambiarla, contactanos.');
    }

    public function test_barber_gets_403_on_view_and_save(): void
    {
        $barber = User::factory()->barber()->create();

        $this->actingAs($barber)->get(route('panel.settings'))->assertForbidden();
        $this->save($this->validData(), $barber)->assertForbidden();

        $this->assertNotSame('#1E40AF', $barber->barbershop->fresh()->primary_color);
    }

    public function test_owner_saves_all_data_normalized(): void
    {
        $this->save($this->validData())
            ->assertRedirect(route('panel.settings'))
            ->assertSessionHas('status');

        $b = $this->owner->barbershop->fresh();
        $this->assertSame('Barbería El Tano', $b->name);
        $this->assertSame('5491122334455', $b->whatsapp);
        $this->assertSame('hola@eltano.example', $b->email);
        $this->assertSame('https://instagram.com/barberiaeltano', $b->instagram_url);
        $this->assertSame(['Lun a Vie: 10 a 20 h', 'Sáb: 9 a 14 h'], $b->opening_hours_text);
        $this->assertSame('#1E40AF', $b->primary_color);

        $this->actingAs($this->owner)->get(route('panel.settings'))
            ->assertSee('5491122334455')
            ->assertSee('Av. Corrientes 1234')
            ->assertSee("Lun a Vie: 10 a 20 h\nSáb: 9 a 14 h", false);
    }

    public function test_slug_and_status_cannot_be_changed_by_owner(): void
    {
        $slug = $this->owner->barbershop->slug;

        $this->save($this->validData(['slug' => 'otro-slug', 'is_active' => 0, 'logo_path' => 'hack.png']));

        $b = $this->owner->barbershop->fresh();
        $this->assertSame($slug, $b->slug);
        $this->assertTrue($b->is_active);
        $this->assertNull($b->logo_path);
    }

    public function test_saving_does_not_touch_other_barbershop(): void
    {
        $other = Barbershop::factory()->create(['name' => 'Otra', 'primary_color' => '#000000']);

        $this->save($this->validData());

        $this->assertSame('Otra', $other->fresh()->name);
        $this->assertSame('#000000', $other->fresh()->primary_color);
    }

    public function test_images_are_resized_to_webp_and_old_ones_deleted(): void
    {
        $this->save($this->validData([
            'logo' => UploadedFile::fake()->image('logo.jpg', 2000, 1000),
            'cover' => UploadedFile::fake()->image('portada.png', 3000, 2000),
        ]))->assertSessionHasNoErrors();

        $b = $this->owner->barbershop->fresh();
        $disk = Storage::disk('public');
        $disk->assertExists([$b->logo_path, $b->cover_path]);
        $this->assertStringEndsWith('.webp', $b->logo_path);

        [$w, $h] = getimagesizefromstring($disk->get($b->logo_path));
        $this->assertSame([512, 256], [$w, $h]);

        [$w, $h] = getimagesizefromstring($disk->get($b->cover_path));
        $this->assertSame([1350, 900], [$w, $h]);

        // Reemplazar el logo borra el anterior.
        $oldLogo = $b->logo_path;
        $this->save($this->validData(['logo' => UploadedFile::fake()->image('nuevo.webp', 300, 300)]));
        $disk->assertMissing($oldLogo);

        // Una imagen chica no se agranda.
        [$w] = getimagesizefromstring($disk->get($b->fresh()->logo_path));
        $this->assertSame(300, $w);
    }

    public function test_remove_logo_and_cover(): void
    {
        $this->save($this->validData([
            'logo' => UploadedFile::fake()->image('logo.png', 100, 100),
            'cover' => UploadedFile::fake()->image('cover.png', 100, 100),
        ]));
        $b = $this->owner->barbershop->fresh();

        $this->save($this->validData(['remove_logo' => '1', 'remove_cover' => '1']));

        Storage::disk('public')->assertMissing([$b->logo_path, $b->cover_path]);
        $this->assertNull($b->fresh()->logo_path);
        $this->assertNull($b->fresh()->cover_path);
    }

    public function test_invalid_images_are_rejected_in_spanish(): void
    {
        $this->save($this->validData([
            'logo' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf'),
            'cover' => UploadedFile::fake()->image('enorme.jpg', 800, 600)->size(3000),
        ]))->assertSessionHasErrors([
            'logo' => 'El logo tiene que ser una imagen JPG, PNG o WebP.',
            'cover' => 'La portada puede pesar hasta 2 MB.',
        ]);

        $this->save($this->validData([
            'logo' => UploadedFile::fake()->create('dibujo.svg', 10, 'image/svg+xml'),
        ]))->assertSessionHasErrors('logo');

        $this->assertNull($this->owner->barbershop->fresh()->logo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_invalid_fields_are_rejected_in_spanish(): void
    {
        $this->save($this->validData([
            'name' => '',
            'whatsapp' => '11 abc 4455',
            'maps_url' => 'mi casa',
            'facebook_url' => 'http://facebook.com/x',
            'primary_color' => 'rojo',
            'opening_hours_text' => str_repeat("renglón\n", 11),
        ]))->assertSessionHasErrors([
            'name' => 'El campo nombre de la barbería es obligatorio.',
            'whatsapp' => 'Escribí el WhatsApp con código de país y solo números, ej. 5491122334455.',
            'maps_url' => 'Pegá un link completo que empiece con https://',
            'facebook_url' => 'Pegá un link completo que empiece con https://',
            'primary_color' => 'Elegí un color válido.',
            'opening_hours_text' => 'Hasta 10 renglones de horarios.',
        ]);
    }

    public function test_optional_fields_can_be_cleared(): void
    {
        $this->save($this->validData());

        $this->save($this->validData([
            'phone' => '', 'whatsapp' => '', 'email' => '', 'instagram_url' => '', 'opening_hours_text' => '',
        ]))->assertSessionHasNoErrors();

        $b = $this->owner->barbershop->fresh();
        $this->assertNull($b->whatsapp);
        $this->assertNull($b->instagram_url);
        $this->assertNull($b->opening_hours_text);
    }

    public function test_if_saving_fails_old_images_are_kept_and_new_ones_removed(): void
    {
        $this->save($this->validData(['logo' => UploadedFile::fake()->image('logo.png', 100, 100)]));
        $oldLogo = $this->owner->barbershop->fresh()->logo_path;

        Barbershop::saving(fn () => throw new \RuntimeException('Falla la base'));

        $this->withoutExceptionHandling();
        try {
            $this->save($this->validData(['logo' => UploadedFile::fake()->image('nuevo.png', 100, 100)]));
            $this->fail('Se esperaba un error al guardar.');
        } catch (\RuntimeException) {
        }

        Storage::disk('public')->assertExists($oldLogo);
        $this->assertSame([$oldLogo], Storage::disk('public')->allFiles());
    }
}

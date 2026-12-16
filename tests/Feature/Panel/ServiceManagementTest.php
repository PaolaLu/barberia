<?php

namespace Tests\Feature\Panel;

use App\Models\Barbershop;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
    }

    private function serviceFor(Barbershop $barbershop, array $attributes = []): Service
    {
        return Service::factory()->create(['barbershop_id' => $barbershop->id, ...$attributes]);
    }

    /** @return array<string, mixed> */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Corte + barba',
            'duration_minutes' => 45,
            'price' => '16.000',
            'description' => 'El combo de siempre.',
        ], $overrides);
    }

    private function servicesOf(Barbershop $barbershop)
    {
        return Service::withoutGlobalScopes()->where('barbershop_id', $barbershop->id)->orderBy('sort_order')->orderBy('id');
    }

    public function test_owner_sees_only_own_services_in_order(): void
    {
        $shop = $this->owner->barbershop;
        $this->serviceFor($shop, ['name' => 'Barba', 'sort_order' => 2, 'price' => 7000]);
        $this->serviceFor($shop, ['name' => 'Corte', 'sort_order' => 1, 'duration_minutes' => 90]);
        $this->serviceFor(Barbershop::factory()->create(), ['name' => 'Servicio ajeno']);

        $this->actingAs($this->owner)->get(route('panel.services.index'))
            ->assertOk()
            ->assertSeeInOrder(['Corte', 'Barba'])
            ->assertSee('1 h 30 min')
            ->assertSee('$ 7.000')
            ->assertDontSee('Servicio ajeno');
    }

    public function test_owner_creates_service_at_the_end_with_price_in_pesos(): void
    {
        $this->serviceFor($this->owner->barbershop, ['sort_order' => 5]);

        $this->actingAs($this->owner)->post(route('panel.services.store'), $this->validData())
            ->assertRedirect(route('panel.services.index'))
            ->assertSessionHas('status', 'Servicio «Corte + barba» creado.');

        $service = $this->servicesOf($this->owner->barbershop)->where('name', 'Corte + barba')->firstOrFail();
        $this->assertSame(16000, $service->price);
        $this->assertSame(45, $service->duration_minutes);
        $this->assertSame(6, $service->sort_order);
        $this->assertTrue($service->is_active);
    }

    public function test_owner_edits_service(): void
    {
        $service = $this->serviceFor($this->owner->barbershop, ['name' => 'Corte', 'price' => 10000]);

        $this->actingAs($this->owner)->get(route('panel.services.edit', $service))->assertOk()->assertSee('Editar servicio');

        $this->actingAs($this->owner)
            ->put(route('panel.services.update', $service), $this->validData(['name' => 'Corte', 'price' => '12500']))
            ->assertRedirect(route('panel.services.index'));

        $this->assertSame(12500, $service->fresh()->price);
    }

    public function test_owner_deactivates_and_reactivates_service(): void
    {
        $service = $this->serviceFor($this->owner->barbershop);

        $this->actingAs($this->owner)->patch(route('panel.services.status', $service));
        $this->assertFalse($service->fresh()->is_active);

        $this->actingAs($this->owner)->get(route('panel.services.index'))->assertSee('Inactivo')->assertSee('Activar');

        $this->actingAs($this->owner)->patch(route('panel.services.status', $service));
        $this->assertTrue($service->fresh()->is_active);
    }

    public function test_owner_reorders_services(): void
    {
        $shop = $this->owner->barbershop;
        $a = $this->serviceFor($shop, ['name' => 'A', 'sort_order' => 1]);
        $b = $this->serviceFor($shop, ['name' => 'B', 'sort_order' => 2]);
        $c = $this->serviceFor($shop, ['name' => 'C', 'sort_order' => 3]);

        $this->actingAs($this->owner)->patch(route('panel.services.move', $c), ['direction' => 'up']);
        $this->assertSame(['A', 'C', 'B'], $this->servicesOf($shop)->pluck('name')->all());

        $this->actingAs($this->owner)->patch(route('panel.services.move', $a), ['direction' => 'down']);
        $this->assertSame(['C', 'A', 'B'], $this->servicesOf($shop)->pluck('name')->all());

        // Ya está primero: no cambia nada.
        $this->actingAs($this->owner)->patch(route('panel.services.move', $c), ['direction' => 'up']);
        $this->assertSame(['C', 'A', 'B'], $this->servicesOf($shop)->pluck('name')->all());

        $this->actingAs($this->owner)->patch(route('panel.services.move', $b), ['direction' => 'sideways'])
            ->assertSessionHasErrors('direction');
    }

    public function test_reordering_does_not_touch_other_barbershop(): void
    {
        $other = Barbershop::factory()->create();
        $x = $this->serviceFor($other, ['name' => 'X', 'sort_order' => 7]);
        $mine = $this->serviceFor($this->owner->barbershop, ['name' => 'M1', 'sort_order' => 1]);
        $this->serviceFor($this->owner->barbershop, ['name' => 'M2', 'sort_order' => 2]);

        $this->actingAs($this->owner)->patch(route('panel.services.move', $mine), ['direction' => 'down']);

        $this->assertSame(7, $x->fresh()->sort_order);
    }

    public function test_barber_gets_403_everywhere(): void
    {
        $barber = User::factory()->barber()->create();
        $service = $this->serviceFor($barber->barbershop);

        $this->actingAs($barber)->get(route('panel.services.index'))->assertForbidden();
        $this->actingAs($barber)->get(route('panel.services.create'))->assertForbidden();
        $this->actingAs($barber)->post(route('panel.services.store'), $this->validData())->assertForbidden();
        $this->actingAs($barber)->get(route('panel.services.edit', $service))->assertForbidden();
        $this->actingAs($barber)->put(route('panel.services.update', $service), $this->validData())->assertForbidden();
        $this->actingAs($barber)->patch(route('panel.services.status', $service))->assertForbidden();
        $this->actingAs($barber)->patch(route('panel.services.move', $service), ['direction' => 'up'])->assertForbidden();

        $this->assertTrue($service->fresh()->is_active);
        $this->assertSame(1, Service::withoutGlobalScopes()->count());
    }

    public function test_service_of_another_barbershop_gives_404_and_is_not_changed(): void
    {
        $foreign = $this->serviceFor(Barbershop::factory()->create(), ['name' => 'Ajeno', 'price' => 5000]);

        $this->actingAs($this->owner)->get(route('panel.services.edit', $foreign))->assertNotFound();
        $this->actingAs($this->owner)->put(route('panel.services.update', $foreign), $this->validData())->assertNotFound();
        $this->actingAs($this->owner)->patch(route('panel.services.status', $foreign))->assertNotFound();
        $this->actingAs($this->owner)->patch(route('panel.services.move', $foreign), ['direction' => 'up'])->assertNotFound();

        $foreign = $foreign->fresh();
        $this->assertSame('Ajeno', $foreign->name);
        $this->assertSame(5000, $foreign->price);
        $this->assertTrue($foreign->is_active);
    }

    public function test_validation_messages_are_in_spanish(): void
    {
        $this->actingAs($this->owner)->post(route('panel.services.store'), [
            'name' => '',
            'duration_minutes' => 10,
            'price' => '12500,50',
        ])->assertSessionHasErrors([
            'name' => 'El campo nombre es obligatorio.',
            'duration_minutes' => 'La duración tiene que ser entre 15 y 240 minutos.',
            'price' => 'Escribí el precio en pesos, sin centavos.',
        ]);

        $this->actingAs($this->owner)->post(route('panel.services.store'), $this->validData(['duration_minutes' => 32]))
            ->assertSessionHasErrors(['duration_minutes' => 'Usá minutos de a 5 (15, 20, 25, 30…).']);

        $this->actingAs($this->owner)->post(route('panel.services.store'), $this->validData(['duration_minutes' => 300, 'price' => '-1']))
            ->assertSessionHasErrors(['duration_minutes', 'price' => 'El precio tiene que ser entre $ 0 y $ 9.999.999.']);

        $this->assertSame(0, Service::withoutGlobalScopes()->count());
    }

    public function test_price_is_a_text_field_with_numeric_keyboard(): void
    {
        $this->actingAs($this->owner)->get(route('panel.services.create'))
            ->assertOk()
            ->assertSee('name="price"', false)
            ->assertSee('type="text"', false)
            ->assertSee('inputmode="numeric"', false);
    }

    public function test_price_with_cents_or_letters_shows_clear_message(): void
    {
        foreach (['12500,50', '12500.5', 'doce mil', '12500 pesos'] as $price) {
            $this->actingAs($this->owner)->post(route('panel.services.store'), $this->validData(['price' => $price]))
                ->assertSessionHasErrors(['price' => 'Escribí el precio en pesos, sin centavos.']);
        }

        $this->assertSame(0, Service::withoutGlobalScopes()->count());

        // Con separador de miles sí se acepta.
        $this->actingAs($this->owner)->post(route('panel.services.store'), $this->validData(['price' => '$ 1.250.000']))
            ->assertSessionHasNoErrors();
        $this->assertSame(1250000, Service::withoutGlobalScopes()->first()->price);
    }

    public function test_name_is_unique_per_barbershop_only(): void
    {
        $this->serviceFor($this->owner->barbershop, ['name' => 'Corte']);
        $this->serviceFor(Barbershop::factory()->create(), ['name' => 'Barba']);

        $this->actingAs($this->owner)->post(route('panel.services.store'), $this->validData(['name' => 'Corte']))
            ->assertSessionHasErrors(['name' => 'Ya tenés un servicio con ese nombre.']);

        $this->actingAs($this->owner)->post(route('panel.services.store'), $this->validData(['name' => 'Barba']))
            ->assertSessionHasNoErrors();

        // Editar sin cambiar el nombre no choca consigo mismo.
        $corte = $this->servicesOf($this->owner->barbershop)->where('name', 'Corte')->first();
        $this->actingAs($this->owner)->put(route('panel.services.update', $corte), $this->validData(['name' => 'Corte']))
            ->assertSessionHasNoErrors();
    }
}

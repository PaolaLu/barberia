<?php

namespace Tests\Feature\Panel;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
    }

    /** @return array<string, int|string> */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'min_advance_minutes' => 120,
            'max_advance_days' => 45,
            'cancel_limit_minutes' => 1440,
            'max_future_bookings_per_phone' => 3,
            'slot_interval_minutes' => 30,
        ], $overrides);
    }

    private function save(array $data, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->owner)->put(route('panel.settings.rules.update'), $data);
    }

    public function test_new_barbershop_has_sensible_defaults(): void
    {
        $b = Barbershop::factory()->create()->fresh();

        $this->assertSame(
            [60, 30, 120, 2, 15],
            [$b->min_advance_minutes, $b->max_advance_days, $b->cancel_limit_minutes, $b->max_future_bookings_per_phone, $b->slot_interval_minutes],
        );
    }

    public function test_owner_sees_rules_with_current_values_selected(): void
    {
        $this->actingAs($this->owner)->get(route('panel.settings.rules'))
            ->assertOk()
            ->assertSee('Anticipación mínima')
            ->assertSee('<option value="60" selected>1 hora</option>', false)
            ->assertSee('<option value="120" selected>Hasta 2 horas antes</option>', false)
            ->assertSee('<option value="15" selected>Cada 15 minutos</option>', false);
    }

    public function test_owner_saves_rules(): void
    {
        $this->save($this->validData())
            ->assertRedirect(route('panel.settings.rules'))
            ->assertSessionHas('status', 'Listo, guardamos las reglas de reserva.');

        $b = $this->owner->barbershop->fresh();
        $this->assertSame(
            [120, 45, 1440, 3, 30],
            [$b->min_advance_minutes, $b->max_advance_days, $b->cancel_limit_minutes, $b->max_future_bookings_per_phone, $b->slot_interval_minutes],
        );
    }

    public function test_barber_gets_403(): void
    {
        $barber = User::factory()->barber()->create();

        $this->actingAs($barber)->get(route('panel.settings.rules'))->assertForbidden();
        $this->save($this->validData(), $barber)->assertForbidden();

        $this->assertSame(60, $barber->barbershop->fresh()->min_advance_minutes);
    }

    public function test_values_out_of_range_or_not_in_list_are_rejected(): void
    {
        $this->save([
            'min_advance_minutes' => 45,
            'max_advance_days' => 91,
            'cancel_limit_minutes' => -1,
            'max_future_bookings_per_phone' => 0,
            'slot_interval_minutes' => 7,
        ])->assertSessionHasErrors([
            'min_advance_minutes' => 'Elegí una de las opciones de anticipación mínima.',
            'max_advance_days' => 'Elegí entre 1 y 90 días.',
            'cancel_limit_minutes' => 'Elegí una de las opciones del límite para cancelar.',
            'max_future_bookings_per_phone' => 'Elegí entre 1 y 5 turnos.',
            'slot_interval_minutes' => 'Elegí uno de los intervalos de la lista.',
        ]);

        $this->save($this->validData(['max_advance_days' => 'muchos']))->assertSessionHasErrors('max_advance_days');

        $this->assertSame(30, $this->owner->barbershop->fresh()->max_advance_days);
    }

    public function test_only_rules_are_saved_and_other_barbershop_is_untouched(): void
    {
        $other = Barbershop::factory()->create();
        $slug = $this->owner->barbershop->slug;

        $this->save($this->validData(['slug' => 'otro', 'is_active' => 0, 'barbershop_id' => $other->id]));

        $mine = $this->owner->barbershop->fresh();
        $this->assertSame($slug, $mine->slug);
        $this->assertTrue($mine->is_active);
        $this->assertSame(60, $other->fresh()->min_advance_minutes);
    }
}

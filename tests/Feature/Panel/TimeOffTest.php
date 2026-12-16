<?php

namespace Tests\Feature\Panel;

use App\Actions\FindAffectedAppointments;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\TimeOff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class TimeOffTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $barberUser;

    private Barber $lucas;

    private Barber $nico;

    protected function setUp(): void
    {
        parent::setUp();

        // Martes 5/1/2027, 10:00.
        Carbon::setTestNow('2027-01-05 10:00:00');

        $this->owner = User::factory()->owner()->create();
        $this->barberUser = User::factory()->barber()->create(['barbershop_id' => $this->owner->barbershop_id]);
        $this->lucas = Barber::factory()->create(['barbershop_id' => $this->owner->barbershop_id, 'name' => 'Lucas']);
        $this->lucas->user()->associate($this->barberUser)->save();
        $this->nico = Barber::factory()->create(['barbershop_id' => $this->owner->barbershop_id, 'name' => 'Nico']);
    }

    /** @return array<string, mixed> */
    private function data(array $overrides = []): array
    {
        return array_merge([
            'barber_id' => $this->lucas->id,
            'all_day' => '1',
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-20',
            'start_time' => '',
            'end_time' => '',
            'reason' => 'Vacaciones',
        ], $overrides);
    }

    private function make(?Barber $barber, string $start, string $end, ?string $reason = null, ?Barbershop $barbershop = null): TimeOff
    {
        $timeOff = new TimeOff;
        $timeOff->forceFill([
            'barbershop_id' => $barbershop?->id ?? $this->owner->barbershop_id,
            'barber_id' => $barber?->id,
            'starts_at' => $start,
            'ends_at' => $end,
            'reason' => $reason,
        ])->save();

        return $timeOff;
    }

    private function all(): Collection
    {
        return TimeOff::withoutGlobalScopes()->orderBy('id')->get();
    }

    public function test_owner_blocks_barber_for_several_full_days(): void
    {
        $this->actingAs($this->owner)->post(route('panel.time-offs.store'), $this->data())
            ->assertRedirect(route('panel.time-offs.index'))
            ->assertSessionHas('status', 'Listo, bloqueamos a Lucas: Del dom 10/1 al mié 20/1 · Todo el día.');

        $timeOff = $this->all()->sole();
        $this->assertSame($this->lucas->id, $timeOff->barber_id);
        $this->assertSame('2027-01-10 00:00', $timeOff->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-01-21 00:00', $timeOff->ends_at->format('Y-m-d H:i')); // el fin no cuenta
        $this->assertSame('Vacaciones', $timeOff->reason);
        $this->assertTrue($timeOff->isAllDay());
    }

    public function test_owner_blocks_whole_barbershop_for_a_holiday(): void
    {
        $this->actingAs($this->owner)->post(route('panel.time-offs.store'), $this->data([
            'barber_id' => '', 'start_date' => '2027-01-06', 'end_date' => '2027-01-06', 'reason' => 'Feriado',
        ]))->assertSessionHas('status', 'Listo, bloqueamos a toda la barbería: Mié 6/1 · Todo el día.');

        $timeOff = $this->all()->sole();
        $this->assertNull($timeOff->barber_id);
        $this->assertSame($this->owner->barbershop_id, $timeOff->barbershop_id);
    }

    public function test_block_by_hours_same_day_and_across_days(): void
    {
        $this->actingAs($this->owner)->post(route('panel.time-offs.store'), $this->data([
            'all_day' => '0', 'start_date' => '2027-01-05', 'end_date' => '2027-01-05',
            'start_time' => '15:00', 'end_time' => '17:00', 'reason' => '',
        ]))->assertSessionHas('status', 'Listo, bloqueamos a Lucas: Mar 5/1, 15:00 a 17:00.');

        $this->actingAs($this->owner)->post(route('panel.time-offs.store'), $this->data([
            'all_day' => '0', 'start_date' => '2027-01-07', 'end_date' => '2027-01-09',
            'start_time' => '15:00', 'end_time' => '12:00',
        ]))->assertSessionHas('status', 'Listo, bloqueamos a Lucas: Del jue 7/1 15:00 al sáb 9/1 12:00.');

        [$first, $second] = $this->all();
        $this->assertNull($first->reason);
        $this->assertFalse($first->isAllDay());
        $this->assertSame('2027-01-09 12:00', $second->ends_at->format('Y-m-d H:i'));
    }

    public function test_validation_errors(): void
    {
        $post = fn (array $data) => $this->actingAs($this->owner)->post(route('panel.time-offs.store'), $this->data($data));

        $post(['start_date' => '2027-01-20', 'end_date' => '2027-01-10'])
            ->assertSessionHasErrors(['end_date' => 'El día de fin no puede ser antes del de inicio.']);

        $post(['all_day' => '0', 'start_date' => '2027-01-06', 'end_date' => '2027-01-06', 'start_time' => '17:00', 'end_time' => '15:00'])
            ->assertSessionHasErrors(['end_time' => 'El inicio tiene que ser antes del fin.']);

        $post(['all_day' => '0', 'start_time' => '', 'end_time' => '12:00'])
            ->assertSessionHasErrors(['start_time' => 'Elegí desde qué hora (o marcá "Todo el día").']);

        $post(['all_day' => '0', 'start_date' => '2027-01-06', 'end_date' => '2027-01-06', 'start_time' => '09:07', 'end_time' => '12:00'])
            ->assertSessionHasErrors(['start_time' => 'Usá minutos de a 5 (por ejemplo 9:05 o 9:10).']);

        // Ya terminó (hoy 10:00), pero uno que empezó antes y sigue en curso vale.
        $post(['all_day' => '0', 'start_date' => '2027-01-05', 'end_date' => '2027-01-05', 'start_time' => '08:00', 'end_time' => '09:30'])
            ->assertSessionHasErrors(['end_date' => 'Ese período ya pasó. Elegí una fecha de hoy en adelante.']);
        $post(['start_date' => '2027-01-04', 'end_date' => '2027-01-04'])
            ->assertSessionHasErrors(['end_date' => 'Ese período ya pasó. Elegí una fecha de hoy en adelante.']);

        $post(['start_date' => '2027-01-10', 'end_date' => '2028-02-10'])
            ->assertSessionHasErrors(['end_date' => 'Un bloqueo puede durar hasta un año.']);

        $post(['reason' => str_repeat('a', 101)])->assertSessionHasErrors('reason');

        $this->assertCount(0, $this->all());

        $post(['all_day' => '0', 'start_date' => '2027-01-05', 'end_date' => '2027-01-05', 'start_time' => '08:00', 'end_time' => '12:00'])
            ->assertSessionHasNoErrors();
    }

    public function test_barber_of_another_barbershop_is_rejected(): void
    {
        $foreign = Barber::factory()->create();

        $this->actingAs($this->owner)->post(route('panel.time-offs.store'), $this->data(['barber_id' => $foreign->id]))
            ->assertSessionHasErrors(['barber_id' => 'Elegí un barbero de la lista.']);

        $this->assertCount(0, $this->all());
    }

    public function test_list_shows_upcoming_first_and_hides_past(): void
    {
        $this->make($this->nico, '2027-01-20 00:00', '2027-01-21 00:00', 'Trámite');
        $this->make(null, '2027-01-06 00:00', '2027-01-07 00:00', 'Feriado');
        $this->make($this->lucas, '2027-01-05 08:00', '2027-01-05 12:00', 'Médico'); // en curso
        $this->make($this->lucas, '2026-12-01 00:00', '2026-12-02 00:00', 'Viejo');

        $this->actingAs($this->owner)->get(route('panel.time-offs.index'))
            ->assertOk()
            ->assertSeeInOrder(['En curso', 'Médico', 'Toda la barbería', 'Trámite'])
            ->assertDontSee('Viejo');

        $this->actingAs($this->owner)->get(route('panel.time-offs.index', ['pasados' => 1]))
            ->assertSee('Viejo')
            ->assertSee('Mar 1/12/2026 · Todo el día')
            ->assertDontSee('Feriado');
    }

    public function test_barber_creates_only_own_blocks(): void
    {
        $this->actingAs($this->barberUser)->get(route('panel.time-offs.create'))
            ->assertOk()
            ->assertDontSee('¿A quién?');

        $this->actingAs($this->barberUser)->post(route('panel.time-offs.store'), $this->data(['barber_id' => $this->nico->id]))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->barberUser)->post(route('panel.time-offs.store'), $this->data(['barber_id' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame([$this->lucas->id, $this->lucas->id], $this->all()->pluck('barber_id')->all());
    }

    public function test_barber_sees_own_and_whole_barbershop_blocks_and_deletes_only_own(): void
    {
        $own = $this->make($this->lucas, '2027-01-10 00:00', '2027-01-11 00:00', 'Mío');
        $holiday = $this->make(null, '2027-01-12 00:00', '2027-01-13 00:00', 'Feriado');
        $other = $this->make($this->nico, '2027-01-14 00:00', '2027-01-15 00:00', 'De Nico');

        $this->actingAs($this->barberUser)->get(route('panel.time-offs.index'))
            ->assertSee('Mío')
            ->assertSee('Feriado')
            ->assertDontSee('De Nico')
            ->assertSee(route('panel.time-offs.destroy', $own))
            ->assertDontSee(route('panel.time-offs.destroy', $holiday));

        $this->actingAs($this->barberUser)->delete(route('panel.time-offs.destroy', $holiday))->assertForbidden();
        $this->actingAs($this->barberUser)->delete(route('panel.time-offs.destroy', $other))->assertForbidden();
        $this->actingAs($this->barberUser)->delete(route('panel.time-offs.destroy', $own))
            ->assertSessionHas('status', 'Bloqueo borrado.');

        $this->assertSame([$holiday->id, $other->id], $this->all()->pluck('id')->all());
    }

    public function test_barber_without_profile_cannot_create(): void
    {
        $loose = User::factory()->barber()->create(['barbershop_id' => $this->owner->barbershop_id]);

        $this->actingAs($loose)->get(route('panel.time-offs.index'))
            ->assertOk()
            ->assertSee('pedile a la barbería que te cargue como barbero');
        $this->actingAs($loose)->get(route('panel.time-offs.create'))->assertForbidden();
        $this->actingAs($loose)->post(route('panel.time-offs.store'), $this->data())->assertForbidden();

        $this->assertCount(0, $this->all());
    }

    public function test_owner_deletes_any_block_of_own_barbershop(): void
    {
        $holiday = $this->make(null, '2027-01-12 00:00', '2027-01-13 00:00');
        $other = $this->make($this->nico, '2027-01-14 00:00', '2027-01-15 00:00');

        $this->actingAs($this->owner)->delete(route('panel.time-offs.destroy', $holiday))->assertRedirect();
        $this->actingAs($this->owner)->delete(route('panel.time-offs.destroy', $other))->assertRedirect();

        $this->assertCount(0, $this->all());
    }

    public function test_block_of_another_barbershop_gives_404(): void
    {
        $otherShop = Barbershop::factory()->create();
        $foreign = $this->make(null, '2027-01-12 00:00', '2027-01-13 00:00', 'Ajeno', $otherShop);

        $this->actingAs($this->owner)->delete(route('panel.time-offs.destroy', $foreign))->assertNotFound();
        $this->actingAs($this->owner)->get(route('panel.time-offs.index'))->assertDontSee('Ajeno');

        $this->assertCount(1, $this->all());
    }

    public function test_warns_about_appointments_in_the_period(): void
    {
        // Hasta HU-12 no hay turnos: se simula lo que va a devolver la búsqueda.
        $this->mock(FindAffectedAppointments::class)->shouldReceive('handle')->andReturn(collect([
            ['when' => 'Dom 10/1 10:00', 'customer' => 'Juan Pérez', 'barber' => 'Lucas'],
            ['when' => 'Lun 11/1 16:30', 'customer' => 'Martín Gil', 'barber' => 'Lucas'],
        ]));

        $this->actingAs($this->owner)->followingRedirects()->post(route('panel.time-offs.store'), $this->data())
            ->assertSee('Hay 2 turnos en ese período. No se cancelan solos: avisales.')
            ->assertSee('Juan Pérez')
            ->assertSee('Lun 11/1 16:30');

        $this->assertCount(1, $this->all()); // el bloqueo se guarda igual
    }

    public function test_no_warning_without_appointments(): void
    {
        $this->actingAs($this->owner)->followingRedirects()->post(route('panel.time-offs.store'), $this->data())
            ->assertDontSee('en ese período');
    }
}

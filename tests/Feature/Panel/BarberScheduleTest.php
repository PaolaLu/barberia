<?php

namespace Tests\Feature\Panel;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarberScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Barber $barber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
        $this->barber = Barber::factory()->create(['barbershop_id' => $this->owner->barbershop_id, 'name' => 'Lucas']);
    }

    /**
     * Semana con todos los días en franco, más los días indicados.
     *
     * @param  array<int, array<int, array{0: string, 1: string}>>  $days
     * @return array<string, mixed>
     */
    private function week(array $days): array
    {
        $input = [];

        foreach (array_keys(BarberSchedule::DAYS) as $day) {
            $slots = $days[$day] ?? [];
            $input[$day] = [
                'active' => $slots ? '1' : '0',
                'slots' => array_map(fn ($s) => ['start' => $s[0], 'end' => $s[1]], $slots),
            ];
        }

        return ['days' => $input];
    }

    private function save(array $days, ?Barber $barber = null, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->owner)
            ->put(route('panel.barbers.schedule.update', $barber ?? $this->barber), $this->week($days));
    }

    /** @return array<int, string> */
    private function rows(): array
    {
        return BarberSchedule::withoutGlobalScopes()->where('barber_id', $this->barber->id)
            ->orderBy('weekday')->orderBy('start_time')->get()
            ->map(fn ($s) => "{$s->weekday} {$s->start}-{$s->end}")->all();
    }

    public function test_owner_saves_week_with_break_and_days_off(): void
    {
        $this->save([
            1 => [['14:00', '20:00'], ['09:00', '13:00']],
            6 => [['09:00', '14:00']],
        ])->assertRedirect(route('panel.barbers.index'))
            ->assertSessionHas('status', 'Guardamos el horario de «Lucas».');

        $this->assertSame(['1 09:00-13:00', '1 14:00-20:00', '6 09:00-14:00'], $this->rows());

        $summary = $this->barber->fresh()->weekSummary();
        $this->assertSame('09:00 a 13:00 y 14:00 a 20:00', $summary[1]);
        $this->assertNull($summary[2]); // franco
        $this->assertSame($this->owner->barbershop_id, BarberSchedule::withoutGlobalScopes()->first()->barbershop_id);
    }

    public function test_saving_again_replaces_previous_slots(): void
    {
        $this->save([1 => [['09:00', '13:00']], 2 => [['09:00', '13:00']]]);
        $this->save([3 => [['10:00', '18:00']]]);

        $this->assertSame(['3 10:00-18:00'], $this->rows());
    }

    public function test_slots_ending_and_starting_at_same_time_do_not_overlap(): void
    {
        $this->save([1 => [['09:00', '13:00'], ['13:00', '20:00']]])->assertSessionHasNoErrors();

        $this->assertCount(2, $this->rows());
    }

    public function test_overlapping_slots_are_rejected(): void
    {
        $this->save([1 => [['09:00', '13:00'], ['12:30', '20:00']]])
            ->assertSessionHasErrors(['days.1' => 'Lunes: los tramos 1 y 2 se superponen.']);

        $this->assertSame([], $this->rows());
    }

    public function test_start_must_be_before_end(): void
    {
        $this->save([3 => [['09:00', '13:00'], ['18:00', '14:00']]])
            ->assertSessionHasErrors(['days.3.slots.1.end' => 'Miércoles, tramo 2: el inicio tiene que ser antes del fin.']);

        $this->save([3 => [['10:00', '10:00']]])
            ->assertSessionHasErrors(['days.3.slots.0.end' => 'Miércoles, tramo 1: el inicio tiene que ser antes del fin.']);
    }

    public function test_time_format_minutes_and_max_slots(): void
    {
        $this->save([2 => [['9', '13:00']]])
            ->assertSessionHasErrors(['days.2.slots.0.start' => 'Martes, tramo 1: la hora de inicio no es válida.']);

        $this->save([2 => [['09:07', '13:00']]])
            ->assertSessionHasErrors(['days.2.slots.0.start' => 'Martes, tramo 1: usá minutos de a 5 (por ejemplo 9:05 o 9:10).']);

        $this->save([2 => [['08:00', '09:00'], ['10:00', '11:00'], ['12:00', '13:00'], ['14:00', '15:00'], ['16:00', '17:00']]])
            ->assertSessionHasErrors(['days.2.slots' => 'Martes: hasta 4 tramos por día.']);

        $this->actingAs($this->owner)->put(route('panel.barbers.schedule.update', $this->barber), ['days' => [
            5 => ['active' => '1', 'slots' => [['start' => '09:00', 'end' => '']]],
        ]])->assertSessionHasErrors(['days.5.slots.0.end' => 'Viernes, tramo 1: completá hasta qué hora.']);

        $this->assertSame([], $this->rows());
    }

    public function test_active_day_needs_a_slot_and_inactive_day_ignores_slots(): void
    {
        $this->actingAs($this->owner)->put(route('panel.barbers.schedule.update', $this->barber), ['days' => [
            1 => ['active' => '1', 'slots' => [['start' => '', 'end' => '']]],
        ]])->assertSessionHasErrors(['days.1' => 'Lunes: cargá al menos un horario o marcá que no atiende.']);

        // Un día que no atiende no guarda los tramos que hayan quedado en el formulario.
        $this->actingAs($this->owner)->put(route('panel.barbers.schedule.update', $this->barber), ['days' => [
            1 => ['active' => '0', 'slots' => [['start' => '09:00', 'end' => '13:00']]],
            2 => ['active' => '1', 'slots' => [['start' => '09:00', 'end' => '13:00']]],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(['2 09:00-13:00'], $this->rows());
    }

    public function test_edit_screen_shows_saved_week(): void
    {
        $this->save([1 => [['09:00', '13:00'], ['14:00', '20:00']]]);

        $this->actingAs($this->owner)->get(route('panel.barbers.schedule.edit', $this->barber))
            ->assertOk()
            ->assertSee('Horario de Lucas')
            ->assertSee('value="14:00"', false)
            ->assertSee('Copiar a todos los días');
    }

    public function test_list_warns_active_barber_without_schedule(): void
    {
        $this->actingAs($this->owner)->get(route('panel.barbers.index'))
            ->assertSee('Sin horario: no va a tener turnos.');

        $this->save([1 => [['09:00', '13:00']]]);

        $this->actingAs($this->owner)->get(route('panel.barbers.index'))
            ->assertDontSee('Sin horario: no va a tener turnos.');
    }

    public function test_barber_sees_only_own_schedule_and_cannot_edit(): void
    {
        $barberUser = User::factory()->barber()->create(['barbershop_id' => $this->owner->barbershop_id]);
        $this->barber->user()->associate($barberUser)->save();
        $this->save([1 => [['10:00', '14:00'], ['15:00', '20:00']]]);

        $this->actingAs($barberUser)->get(route('panel.home'))->assertSee('Mi horario');
        $this->actingAs($barberUser)->get(route('panel.my-schedule'))
            ->assertOk()
            ->assertSee('10:00 a 14:00 y 15:00 a 20:00')
            ->assertSee('No atiende');

        $other = Barber::factory()->create(['barbershop_id' => $this->owner->barbershop_id]);
        $this->actingAs($barberUser)->get(route('panel.barbers.schedule.edit', $other))->assertForbidden();
        $this->actingAs($barberUser)->get(route('panel.barbers.schedule.edit', $this->barber))->assertForbidden();
        $this->save([2 => [['09:00', '13:00']]], $this->barber, $barberUser)->assertForbidden();

        $this->assertCount(2, $this->rows());
    }

    public function test_barber_without_profile_sees_message(): void
    {
        $barberUser = User::factory()->barber()->create(['barbershop_id' => $this->owner->barbershop_id]);

        $this->actingAs($barberUser)->get(route('panel.my-schedule'))
            ->assertOk()
            ->assertSee('Todavía no tenés horario cargado.');
    }

    public function test_barber_of_another_barbershop_gives_404(): void
    {
        $foreign = Barber::factory()->create(['barbershop_id' => Barbershop::factory()->create()->id]);

        $this->actingAs($this->owner)->get(route('panel.barbers.schedule.edit', $foreign))->assertNotFound();
        $this->save([1 => [['09:00', '13:00']]], $foreign)->assertNotFound();

        $this->assertSame(0, BarberSchedule::withoutGlobalScopes()->count());
    }
}

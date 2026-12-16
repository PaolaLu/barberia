<?php

namespace Tests\Feature\Panel;

use App\Enums\UserRole;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Service;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BarberManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Service $corte;

    private Service $barba;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('public');

        $this->owner = User::factory()->owner()->create(['name' => 'Marcelo Gómez']);
        $this->corte = Service::factory()->create(['barbershop_id' => $this->owner->barbershop_id, 'name' => 'Corte']);
        $this->barba = Service::factory()->create(['barbershop_id' => $this->owner->barbershop_id, 'name' => 'Barba']);
    }

    /** @return array<string, mixed> */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Lucas Fernández',
            'email' => '',
            'bio' => 'Especialista en fades.',
            'services' => [$this->corte->id, $this->barba->id],
        ], $overrides);
    }

    private function barbers()
    {
        return Barber::withoutGlobalScopes()->where('barbershop_id', $this->owner->barbershop_id)->orderBy('sort_order')->orderBy('id');
    }

    private function barberFor(Barbershop|int $barbershop, array $attributes = []): Barber
    {
        $id = $barbershop instanceof Barbershop ? $barbershop->id : $barbershop;

        return Barber::factory()->create(['barbershop_id' => $id, ...$attributes]);
    }

    public function test_owner_creates_barber_without_email(): void
    {
        $this->actingAs($this->owner)->post(route('panel.barbers.store'), $this->validData())
            ->assertRedirect(route('panel.barbers.index'))
            ->assertSessionHas('status', 'Barbero «Lucas Fernández» creado.');

        $barber = $this->barbers()->firstOrFail();
        $this->assertNull($barber->user_id);
        $this->assertTrue($barber->is_active);
        $this->assertEqualsCanonicalizing([$this->corte->id, $this->barba->id], $barber->services->pluck('id')->all());
        Notification::assertNothingSent();
    }

    public function test_owner_creates_barber_with_email_and_invitation_is_sent(): void
    {
        $this->actingAs($this->owner)->post(route('panel.barbers.store'), $this->validData(['email' => 'Lucas@Example.com']))
            ->assertSessionHas('status');

        $barber = $this->barbers()->firstOrFail();
        $user = $barber->user;
        $this->assertSame('lucas@example.com', $user->email);
        $this->assertSame(UserRole::Barber, $user->role);
        $this->assertSame($this->owner->barbershop_id, $user->barbershop_id);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, WelcomeNotification::class, function ($notification) use ($user) {
            return str_contains(implode(' ', $notification->toMail($user)->introLines), 'Te sumaron como barbero');
        });
    }

    public function test_email_can_be_added_later_but_not_changed(): void
    {
        $barber = $this->barberFor($this->owner->barbershop_id, ['name' => 'Nico']);
        $barber->services()->sync([$this->corte->id]);

        $this->actingAs($this->owner)->put(route('panel.barbers.update', $barber), $this->validData(['name' => 'Nico', 'email' => 'nico@example.com']))
            ->assertSessionHas('status', 'Guardamos «Nico» y le mandamos el email para crear su contraseña.');
        $user = $barber->fresh()->user;
        $this->assertSame('nico@example.com', $user->email);

        // Ya tiene usuario: el email que venga se ignora.
        $this->actingAs($this->owner)->put(route('panel.barbers.update', $barber), $this->validData(['name' => 'Nico', 'email' => 'otro@example.com']));
        $this->assertSame('nico@example.com', $user->fresh()->email);
        $this->assertDatabaseMissing('users', ['email' => 'otro@example.com']);
        Notification::assertSentToTimes($user, WelcomeNotification::class, 1);
    }

    public function test_owner_also_attends_only_once(): void
    {
        $this->actingAs($this->owner)->get(route('panel.barbers.index'))->assertSee('Yo también atiendo');

        $this->actingAs($this->owner)->post(route('panel.barbers.add-me'))
            ->assertRedirect();

        $barber = $this->barbers()->firstOrFail();
        $this->assertSame($this->owner->id, $barber->user_id);
        $this->assertSame('Marcelo Gómez', $barber->name);
        $this->assertCount(2, $barber->services);
        $this->assertSame(UserRole::Owner, $this->owner->fresh()->role);
        Notification::assertNothingSent();

        $this->actingAs($this->owner)->post(route('panel.barbers.add-me'))
            ->assertSessionHas('status', 'Ya tenés tu ficha de barbero.');
        $this->assertSame(1, $this->barbers()->count());

        $this->actingAs($this->owner)->get(route('panel.barbers.index'))
            ->assertDontSee('Yo también atiendo')
            ->assertSee('Vos');
    }

    public function test_photo_is_resized_and_replaced(): void
    {
        $this->actingAs($this->owner)->post(route('panel.barbers.store'), $this->validData([
            'photo' => UploadedFile::fake()->image('lucas.jpg', 1200, 1600),
        ]))->assertSessionHasNoErrors();

        $barber = $this->barbers()->firstOrFail();
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($barber->photo_path));
        $this->assertSame([450, 600], [$w, $h]);
        $this->assertStringEndsWith('.webp', $barber->photo_path);

        $old = $barber->photo_path;
        $this->actingAs($this->owner)->put(route('panel.barbers.update', $barber), $this->validData(['remove_photo' => '1']));
        Storage::disk('public')->assertMissing($old);
        $this->assertNull($barber->fresh()->photo_path);
    }

    public function test_deactivating_barber_blocks_login_and_reactivating_restores_it(): void
    {
        $this->actingAs($this->owner)->post(route('panel.barbers.store'), $this->validData(['email' => 'lucas@example.com']));
        $barber = $this->barbers()->firstOrFail();
        $user = $barber->user;
        $user->forceFill(['password' => 'password', 'email_verified_at' => now()])->save();

        $this->actingAs($this->owner)->patch(route('panel.barbers.status', $barber))
            ->assertSessionHas('status', '«Lucas Fernández» quedó inactivo: no se ofrece en la reserva y no puede entrar al panel.');
        $this->assertFalse($barber->fresh()->is_active);
        $this->assertFalse($user->fresh()->is_active);

        $this->post('/logout');
        $this->post('/login', ['email' => 'lucas@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Tu cuenta está suspendida, contactanos']);

        $this->actingAs($this->owner)->patch(route('panel.barbers.status', $barber));
        $this->assertTrue($user->fresh()->is_active);

        $this->post('/logout');
        $this->post('/login', ['email' => 'lucas@example.com', 'password' => 'password'])
            ->assertRedirect(route('panel.home'));
    }

    public function test_deactivating_owner_barber_does_not_block_owner(): void
    {
        $this->actingAs($this->owner)->post(route('panel.barbers.add-me'));
        $barber = $this->barbers()->firstOrFail();

        $this->actingAs($this->owner)->patch(route('panel.barbers.status', $barber));

        $this->assertFalse($barber->fresh()->is_active);
        $this->assertTrue($this->owner->fresh()->is_active);
        $this->actingAs($this->owner)->get(route('panel.barbers.index'))->assertOk();
    }

    public function test_owner_reorders_barbers(): void
    {
        $a = $this->barberFor($this->owner->barbershop_id, ['name' => 'A', 'sort_order' => 1]);
        $this->barberFor($this->owner->barbershop_id, ['name' => 'B', 'sort_order' => 2]);

        $this->actingAs($this->owner)->patch(route('panel.barbers.move', $a), ['direction' => 'down']);

        $this->assertSame(['B', 'A'], $this->barbers()->pluck('name')->all());
    }

    public function test_pending_invitation_can_be_resent(): void
    {
        $this->actingAs($this->owner)->post(route('panel.barbers.store'), $this->validData(['email' => 'lucas@example.com']));
        $barber = $this->barbers()->firstOrFail();

        $this->actingAs($this->owner)->get(route('panel.barbers.index'))->assertSee('Reenviar invitación');
        $this->actingAs($this->owner)->post(route('panel.barbers.invitation', $barber))
            ->assertSessionHas('status', 'Le reenviamos la invitación a lucas@example.com.');
        Notification::assertSentToTimes($barber->user, WelcomeNotification::class, 2);

        $barber->user->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($this->owner)->post(route('panel.barbers.invitation', $barber))->assertNotFound();
    }

    public function test_barber_gets_403_everywhere(): void
    {
        $barberUser = User::factory()->barber()->create(['barbershop_id' => $this->owner->barbershop_id]);
        $barber = $this->barberFor($this->owner->barbershop_id);

        $this->actingAs($barberUser)->get(route('panel.barbers.index'))->assertForbidden();
        $this->actingAs($barberUser)->get(route('panel.barbers.create'))->assertForbidden();
        $this->actingAs($barberUser)->post(route('panel.barbers.store'), $this->validData())->assertForbidden();
        $this->actingAs($barberUser)->post(route('panel.barbers.add-me'))->assertForbidden();
        $this->actingAs($barberUser)->get(route('panel.barbers.edit', $barber))->assertForbidden();
        $this->actingAs($barberUser)->put(route('panel.barbers.update', $barber), $this->validData())->assertForbidden();
        $this->actingAs($barberUser)->patch(route('panel.barbers.status', $barber))->assertForbidden();
        $this->actingAs($barberUser)->patch(route('panel.barbers.move', $barber), ['direction' => 'up'])->assertForbidden();

        $this->assertTrue($barber->fresh()->is_active);
        $this->assertSame(1, $this->barbers()->count());
    }

    public function test_barber_of_another_barbershop_gives_404(): void
    {
        $other = Barbershop::factory()->create();
        $foreign = $this->barberFor($other, ['name' => 'Ajeno']);

        $this->actingAs($this->owner)->get(route('panel.barbers.edit', $foreign))->assertNotFound();
        $this->actingAs($this->owner)->put(route('panel.barbers.update', $foreign), $this->validData())->assertNotFound();
        $this->actingAs($this->owner)->patch(route('panel.barbers.status', $foreign))->assertNotFound();
        $this->actingAs($this->owner)->patch(route('panel.barbers.move', $foreign), ['direction' => 'up'])->assertNotFound();
        $this->actingAs($this->owner)->post(route('panel.barbers.invitation', $foreign))->assertNotFound();
        $this->actingAs($this->owner)->get(route('panel.barbers.index'))->assertDontSee('Ajeno');

        $this->assertSame('Ajeno', $foreign->fresh()->name);
        $this->assertTrue($foreign->fresh()->is_active);
    }

    public function test_service_of_another_barbershop_is_rejected(): void
    {
        $foreignService = Service::factory()->create();

        $this->actingAs($this->owner)
            ->post(route('panel.barbers.store'), $this->validData(['services' => [$this->corte->id, $foreignService->id]]))
            ->assertSessionHasErrors(['services.1' => 'Uno de los servicios no es válido.']);

        $this->assertSame(0, $this->barbers()->count());
    }

    public function test_validation_messages_are_in_spanish(): void
    {
        User::factory()->create(['email' => 'usado@example.com']);

        $this->actingAs($this->owner)->post(route('panel.barbers.store'), [
            'name' => '',
            'email' => 'usado@example.com',
            'services' => [],
            'photo' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
        ])->assertSessionHasErrors([
            'name' => 'El campo nombre es obligatorio.',
            'email' => 'Ya existe un usuario con ese email.',
            'services' => 'Marcá al menos un servicio que haga.',
            'photo' => 'La foto tiene que ser una imagen JPG, PNG o WebP.',
        ]);

        $this->assertSame(0, $this->barbers()->count());
    }
}

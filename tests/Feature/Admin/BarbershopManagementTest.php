<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Barbershop;
use App\Models\User;
use App\Notifications\OwnerWelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BarbershopManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->superadmin()->create();
    }

    /** @return array<string, string> */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Barbería Don Pepe',
            'slug' => 'don-pepe',
            'primary_color' => '#1E40AF',
            'owner_name' => 'José Pérez',
            'owner_email' => 'pepe@example.com',
        ], $overrides);
    }

    public function test_only_superadmin_can_manage_barbershops(): void
    {
        foreach ([User::factory()->owner()->create(), User::factory()->barber()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.home'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.barbershops.create'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.barbershops.store'), $this->validData())->assertForbidden();
            $this->actingAs($user)->patch(route('admin.barbershops.status', $user->barbershop))->assertForbidden();
        }

        $this->assertDatabaseMissing('barbershops', ['slug' => 'don-pepe']);
    }

    public function test_listing_shows_barbershops_with_status_and_date(): void
    {
        Barbershop::factory()->create(['name' => 'Barbería Activa']);
        Barbershop::factory()->suspended()->create(['name' => 'Barbería Cerrada']);

        $this->actingAs($this->admin)->get(route('admin.home'))
            ->assertOk()
            ->assertSee('Barbería Activa')
            ->assertSee('Barbería Cerrada')
            ->assertSee('Activa')
            ->assertSee('Suspendida')
            ->assertSee(now()->format('d/m/Y'));
    }

    public function test_superadmin_creates_barbershop_with_owner_and_owner_gets_email(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.barbershops.store'), $this->validData())
            ->assertRedirect(route('admin.home'))
            ->assertSessionHas('status');

        $barbershop = Barbershop::where('slug', 'don-pepe')->firstOrFail();
        $this->assertSame('Barbería Don Pepe', $barbershop->name);
        $this->assertSame('#1E40AF', $barbershop->primary_color);
        $this->assertTrue($barbershop->is_active);

        $owner = User::where('email', 'pepe@example.com')->firstOrFail();
        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertSame($barbershop->id, $owner->barbershop_id);
        $this->assertTrue($owner->is_active);
        $this->assertNull($owner->email_verified_at);

        Notification::assertSentTo($owner, OwnerWelcomeNotification::class);
    }

    public function test_welcome_email_is_in_spanish_and_links_to_password_screen(): void
    {
        $this->actingAs($this->admin)->post(route('admin.barbershops.store'), $this->validData());

        $owner = User::where('email', 'pepe@example.com')->firstOrFail();

        Notification::assertSentTo($owner, OwnerWelcomeNotification::class, function ($notification) use ($owner) {
            $mail = $notification->toMail($owner);

            return $mail->actionText === 'Crear mi contraseña'
                && str_contains($mail->actionUrl, '/reset-password/'.$notification->token)
                && str_contains($mail->subject, 'está lista');
        });
    }

    public function test_slug_is_generated_from_name_when_empty_and_never_repeats(): void
    {
        Barbershop::factory()->create(['slug' => 'barberia-el-nono']);

        $this->actingAs($this->admin)->post(route('admin.barbershops.store'), $this->validData([
            'name' => 'Barbería El Ñoño',
            'slug' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('barbershops', ['name' => 'Barbería El Ñoño', 'slug' => 'barberia-el-nono-2']);
    }

    public function test_generated_slug_skips_reserved_words(): void
    {
        $this->actingAs($this->admin)->post(route('admin.barbershops.store'), $this->validData([
            'name' => 'Panel',
            'slug' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('barbershops', ['slug' => 'panel-2']);
    }

    public function test_repeated_slug_typed_by_hand_is_rejected(): void
    {
        Barbershop::factory()->create(['slug' => 'don-pepe']);

        $this->actingAs($this->admin)
            ->post(route('admin.barbershops.store'), $this->validData())
            ->assertSessionHasErrors(['slug' => 'Esa dirección web ya la usa otra barbería.']);
    }

    public function test_reserved_slugs_are_rejected(): void
    {
        foreach (['admin', 'login', 'panel', 'privacidad'] as $slug) {
            $this->actingAs($this->admin)
                ->post(route('admin.barbershops.store'), $this->validData(['slug' => $slug]))
                ->assertSessionHasErrors(['slug' => 'Esa dirección web está reservada por el sistema. Elegí otra.']);
        }

        $this->assertDatabaseCount('barbershops', 0);
    }

    public function test_slug_with_invalid_format_is_rejected(): void
    {
        foreach (['Don Pepe', 'don_pepe', 'peñón', '-pepe', 'pepe--x'] as $slug) {
            $this->actingAs($this->admin)
                ->post(route('admin.barbershops.store'), $this->validData(['slug' => $slug]))
                ->assertSessionHasErrors('slug');
        }
    }

    public function test_owner_email_already_used_is_rejected(): void
    {
        User::factory()->create(['email' => 'pepe@example.com']);

        $this->actingAs($this->admin)
            ->post(route('admin.barbershops.store'), $this->validData(['owner_email' => 'PEPE@example.com']))
            ->assertSessionHasErrors(['owner_email' => 'Ya existe un usuario con ese email.']);

        $this->assertDatabaseMissing('barbershops', ['slug' => 'don-pepe']);
    }

    public function test_invalid_color_and_missing_fields_are_rejected_in_spanish(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.barbershops.store'), [
                'name' => '', 'slug' => '', 'primary_color' => 'rojo', 'owner_name' => '', 'owner_email' => 'no-es-email',
            ])
            ->assertSessionHasErrors([
                'name' => 'El campo nombre de la barbería es obligatorio.',
                'primary_color' => 'Elegí un color válido.',
                'owner_name' => 'El campo nombre del dueño es obligatorio.',
                'owner_email',
            ]);
    }

    public function test_owner_sets_password_with_welcome_link_and_logs_in(): void
    {
        $this->actingAs($this->admin)->post(route('admin.barbershops.store'), $this->validData());
        $this->post('/logout');

        $owner = User::where('email', 'pepe@example.com')->firstOrFail();
        $token = null;
        Notification::assertSentTo($owner, OwnerWelcomeNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $owner->email]))->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $owner->email,
            'password' => 'clave-segura-123',
            'password_confirmation' => 'clave-segura-123',
        ])->assertRedirect(route('login'));

        $this->assertNotNull($owner->fresh()->email_verified_at);

        $this->post('/login', ['email' => $owner->email, 'password' => 'clave-segura-123'])
            ->assertRedirect(route('panel.home'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_invitation_can_be_resent_only_while_pending(): void
    {
        $this->actingAs($this->admin)->post(route('admin.barbershops.store'), $this->validData());
        $barbershop = Barbershop::where('slug', 'don-pepe')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.home'))->assertSee('Reenviar invitación');

        $this->actingAs($this->admin)
            ->post(route('admin.barbershops.invitation', $barbershop))
            ->assertSessionHas('status', 'Le reenviamos la invitación a pepe@example.com.');

        Notification::assertSentToTimes($barbershop->owner, OwnerWelcomeNotification::class, 2);

        $barbershop->owner->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($this->admin)->get(route('admin.home'))->assertDontSee('Reenviar invitación');
        $this->actingAs($this->admin)->post(route('admin.barbershops.invitation', $barbershop))->assertNotFound();
    }

    public function test_suspending_blocks_login_and_reactivating_allows_it_again(): void
    {
        $owner = User::factory()->owner()->create();
        $barbershop = $owner->barbershop;

        $this->actingAs($this->admin)
            ->patch(route('admin.barbershops.status', $barbershop))
            ->assertSessionHas('status');
        $this->assertFalse($barbershop->fresh()->is_active);

        $this->post('/logout');
        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Tu cuenta está suspendida, contactanos']);
        $this->assertGuest();

        $this->actingAs($this->admin)->patch(route('admin.barbershops.status', $barbershop));
        $this->assertTrue($barbershop->fresh()->is_active);

        $this->post('/logout');
        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect(route('panel.home'));
    }
}

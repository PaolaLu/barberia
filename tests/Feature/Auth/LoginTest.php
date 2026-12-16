<?php

namespace Tests\Feature\Auth;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_is_shown_in_spanish(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Ingresar')
            ->assertSee('Olvidé mi contraseña');
    }

    public function test_active_owner_logs_in_and_goes_to_panel(): void
    {
        $user = User::factory()->owner()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('panel.home'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('panel.home'))->assertOk();
    }

    public function test_superadmin_without_barbershop_logs_in_and_goes_to_admin(): void
    {
        $user = User::factory()->superadmin()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_owner_is_not_sent_to_an_intended_url_outside_the_panel(): void
    {
        $user = User::factory()->owner()->create();

        $this->get('/admin')->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('panel.home'));
    }

    public function test_owner_returns_to_the_intended_panel_url(): void
    {
        $user = User::factory()->owner()->create();

        $this->get(route('panel.settings'))->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('panel.settings'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Tu cuenta está suspendida, contactanos']);

        $this->assertGuest();
    }

    public function test_user_of_suspended_barbershop_cannot_log_in(): void
    {
        $user = User::factory()->owner()
            ->for(Barbershop::factory()->suspended())
            ->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Tu cuenta está suspendida, contactanos']);

        $this->assertGuest();
    }

    public function test_logged_in_user_is_logged_out_when_barbershop_gets_suspended(): void
    {
        $user = User::factory()->owner()->create();

        $user->barbershop->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('panel.home'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Tu cuenta está suspendida, contactanos']);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'incorrecta']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('panel.home'))->assertRedirect(route('login'));
        $this->get(route('admin.home'))->assertRedirect(route('login'));
    }

    public function test_barber_cannot_open_barbershop_settings(): void
    {
        $barber = User::factory()->barber()->create();

        $this->actingAs($barber)->get(route('panel.home'))
            ->assertOk()
            ->assertDontSee('Configuración de la barbería');

        $this->actingAs($barber)->get(route('panel.settings'))->assertForbidden();
    }

    public function test_owner_can_open_barbershop_settings(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get(route('panel.settings'))->assertOk();
    }

    public function test_only_superadmin_can_open_admin_panel(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.home'))->assertForbidden();

        $this->actingAs(User::factory()->barber()->create())
            ->get(route('admin.home'))->assertForbidden();

        $this->actingAs(User::factory()->superadmin()->create())
            ->get(route('admin.home'))->assertOk();
    }

    public function test_superadmin_does_not_use_barbershop_panel(): void
    {
        $this->actingAs(User::factory()->superadmin()->create())
            ->get(route('panel.home'))->assertForbidden();
    }

    public function test_logged_in_user_opening_login_goes_to_own_panel(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/login')->assertRedirect(route('panel.home'));

        $this->actingAs(User::factory()->superadmin()->create())
            ->get('/login')->assertRedirect(route('admin.home'));
    }
}

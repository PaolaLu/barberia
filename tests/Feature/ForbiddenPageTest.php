<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForbiddenPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_403_page_is_in_spanish_with_link_to_own_home(): void
    {
        $barber = User::factory()->barber()->create();

        $this->actingAs($barber)->get(route('panel.settings'))
            ->assertForbidden()
            ->assertSee('No tenés permiso para ver esta página.')
            ->assertSee('Volver al inicio')
            ->assertSee(route('panel.home'))
            ->assertDontSee('This action is unauthorized');
    }
}

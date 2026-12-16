<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Service;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DevSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function seedAsLocal(): void
    {
        // El seeder solo corre en local; después se vuelve a "testing"
        // para que las requests de prueba funcionen igual que siempre.
        $this->app['env'] = 'local';
        $this->seed(DevSeeder::class);
        $this->app['env'] = 'testing';
    }

    public function test_dev_users_can_log_in_with_password(): void
    {
        $this->seedAsLocal();

        $cases = [
            'superadmin@barberia.test' => route('admin.home'),
            'dueno@barberia.test' => route('panel.home'),
            'barbero@barberia.test' => route('panel.home'),
        ];

        foreach ($cases as $email => $home) {
            $this->post('/login', ['email' => $email, 'password' => 'password'])
                ->assertRedirect($home);

            $this->assertAuthenticated();
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_owner_of_suspended_barbershop_is_blocked(): void
    {
        $this->seedAsLocal();

        $this->from('/login')
            ->post('/login', ['email' => 'suspendido@barberia.test', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Tu cuenta está suspendida, contactanos']);

        $this->assertGuest();
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seedAsLocal();
        $this->seedAsLocal();

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('barbershops', 2);
    }

    public function test_seeder_does_nothing_outside_local(): void
    {
        $this->app['env'] = 'production';
        $this->app->make(DevSeeder::class)->run();
        $this->app['env'] = 'testing';

        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_barbershop_has_full_data_and_images(): void
    {
        $this->seedAsLocal();
        $this->seedAsLocal(); // las imágenes viejas se borran, no se acumulan

        $barbershop = Barbershop::where('slug', 'barberia-el-tano')->firstOrFail();

        $this->assertSame('5491122334455', $barbershop->whatsapp);
        $this->assertNotEmpty($barbershop->opening_hours_text);
        Storage::disk('public')->assertExists([$barbershop->logo_path, $barbershop->cover_path]);
        $this->assertCount(2, Storage::disk('public')->files('barbershops/'.$barbershop->id));
    }

    public function test_demo_barbershop_has_services_without_duplicates(): void
    {
        $this->seedAsLocal();
        $this->seedAsLocal();

        $barbershop = Barbershop::where('slug', 'barberia-el-tano')->firstOrFail();
        $services = Service::withoutGlobalScopes()->where('barbershop_id', $barbershop->id)->orderBy('sort_order')->get();

        $this->assertCount(6, $services);
        $this->assertSame('Corte', $services->first()->name);
        $this->assertSame(12000, $services->first()->price);
        $this->assertFalse($services->firstWhere('name', 'Color')->is_active);
    }
}

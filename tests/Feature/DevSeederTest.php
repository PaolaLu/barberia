<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Barbershop;
use App\Models\Service;
use App\Models\TimeOff;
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

    public function test_demo_barbershop_has_three_barbers_with_photos(): void
    {
        $this->seedAsLocal();
        $this->seedAsLocal();

        $barbershop = Barbershop::where('slug', 'barberia-el-tano')->firstOrFail();
        $barbers = Barber::withoutGlobalScopes()->with('user', 'services')->where('barbershop_id', $barbershop->id)->orderBy('sort_order')->get();

        $this->assertSame(['Lucas Fernández', 'Marcelo Gómez', 'Nico Díaz'], $barbers->pluck('name')->all());
        $this->assertSame('barbero@barberia.test', $barbers[0]->user->email);
        $this->assertSame('dueno@barberia.test', $barbers[1]->user->email);
        $this->assertNull($barbers[2]->user_id);
        $this->assertTrue($barbers->every(fn ($b) => $b->services->isNotEmpty() && Storage::disk('public')->exists($b->photo_path)));
        $this->assertCount(3, Storage::disk('public')->files('barbershops/'.$barbershop->id.'/barbers'));
    }

    public function test_demo_barbers_have_weekly_schedules(): void
    {
        $this->seedAsLocal();
        $this->seedAsLocal();

        $lucas = Barber::withoutGlobalScopes()->with('schedules')->where('name', 'Lucas Fernández')->firstOrFail();

        $this->assertCount(11, $lucas->schedules); // 5 días × 2 tramos + sábado
        $this->assertSame('10:00 a 14:00 y 15:00 a 20:00', $lucas->weekSummary()[1]);
        $this->assertNull($lucas->weekSummary()[7]);
        $this->assertSame(27, BarberSchedule::withoutGlobalScopes()->count()); // 11 + 10 + 6
    }

    public function test_demo_has_upcoming_and_past_time_offs(): void
    {
        $this->seedAsLocal();
        $this->seedAsLocal();

        $timeOffs = TimeOff::withoutGlobalScopes()->get();

        $this->assertCount(4, $timeOffs);
        $this->assertSame(1, $timeOffs->whereNull('barber_id')->count());
        $this->assertSame(3, $timeOffs->filter(fn ($t) => $t->ends_at->isFuture())->count());
    }
}

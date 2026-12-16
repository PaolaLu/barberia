<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Concerns\BelongsToBarbershop;
use App\Models\Scopes\BarbershopScope;
use App\Models\User;
use App\Services\CurrentBarbershop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * HU-01: una barbería nunca ve datos de otra.
 * Usa un modelo de prueba (ScopedItem) hasta que existan barberos, servicios, etc.
 */
class BarbershopIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Barbershop $shopA;

    private Barbershop $shopB;

    private ScopedItem $itemA;

    private ScopedItem $itemB;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('scoped_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barbershop_id')->constrained();
            $table->string('name');
            $table->timestamps();
        });

        // Rutas de prueba con la misma forma que tendrán las reales.
        Route::middleware('web')->group(function () {
            Route::get('/_test/panel/items', fn () => ScopedItem::orderBy('id')->pluck('name'));
            Route::get('/_test/panel/items/{item}', fn (ScopedItem $item) => $item->name);
            Route::middleware('barbershop.slug')->group(function () {
                Route::get('/_test/{slug}/items', fn () => ScopedItem::orderBy('id')->pluck('name'));
                Route::get('/_test/{slug}/items/{item}', fn (string $slug, ScopedItem $item) => $item->name);
            });
        });

        $this->shopA = Barbershop::factory()->create(['slug' => 'barberia-a']);
        $this->shopB = Barbershop::factory()->create(['slug' => 'barberia-b']);
        $this->itemA = ScopedItem::withoutGlobalScope(BarbershopScope::class)
            ->create(['barbershop_id' => $this->shopA->id, 'name' => 'Corte A']);
        $this->itemB = ScopedItem::withoutGlobalScope(BarbershopScope::class)
            ->create(['barbershop_id' => $this->shopB->id, 'name' => 'Corte B']);
    }

    // --- Panel (barbería del usuario logueado) ---

    public function test_a_user_of_a_only_lists_records_of_a(): void
    {
        $this->actingAs($this->userOf($this->shopA))
            ->get('/_test/panel/items')
            ->assertOk()
            ->assertExactJson(['Corte A']);
    }

    public function test_a_user_of_a_can_open_their_own_record_by_url(): void
    {
        $this->actingAs($this->userOf($this->shopA))
            ->get("/_test/panel/items/{$this->itemA->id}")
            ->assertOk()
            ->assertSee('Corte A');
    }

    public function test_a_user_of_a_gets_404_when_opening_a_record_of_b_by_url(): void
    {
        $this->actingAs($this->userOf($this->shopA))
            ->get("/_test/panel/items/{$this->itemB->id}")
            ->assertNotFound();
    }

    // --- Sitio público (barbería del slug) ---

    public function test_the_public_site_only_lists_records_of_the_slug_barbershop(): void
    {
        $this->get('/_test/barberia-b/items')
            ->assertOk()
            ->assertExactJson(['Corte B']);
    }

    public function test_the_public_site_gets_404_for_a_record_of_another_barbershop(): void
    {
        $this->get("/_test/barberia-b/items/{$this->itemA->id}")->assertNotFound();
    }

    public function test_the_slug_wins_over_the_logged_in_users_barbershop(): void
    {
        $this->actingAs($this->userOf($this->shopA))
            ->get('/_test/barberia-b/items')
            ->assertOk()
            ->assertExactJson(['Corte B']);
    }

    public function test_an_unknown_slug_gets_404(): void
    {
        $this->get('/_test/no-existe/items')->assertNotFound();
    }

    public function test_a_suspended_barbershop_slug_gets_404(): void
    {
        $this->shopB->update(['is_active' => false]);

        $this->get('/_test/barberia-b/items')->assertNotFound();
    }

    // --- Autocompletado y casos sin barbería ---

    public function test_barbershop_id_is_filled_automatically_on_create(): void
    {
        app(CurrentBarbershop::class)->set($this->shopA->id);

        $item = ScopedItem::create(['name' => 'Barba']);

        $this->assertSame($this->shopA->id, $item->barbershop_id);
    }

    public function test_without_a_current_barbershop_nothing_is_returned(): void
    {
        $this->assertCount(0, ScopedItem::all());
    }

    public function test_superadmin_sees_everything_only_without_the_global_scope(): void
    {
        $superadmin = User::factory()->create(['barbershop_id' => null]);

        $this->actingAs($superadmin)
            ->get('/_test/panel/items')
            ->assertOk()
            ->assertExactJson([]);

        $this->assertCount(2, ScopedItem::withoutGlobalScope(BarbershopScope::class)->get());
    }

    public function test_users_have_no_global_scope_so_login_can_find_them(): void
    {
        $userB = $this->userOf($this->shopB);
        app(CurrentBarbershop::class)->set($this->shopA->id);

        $this->assertTrue(User::where('email', $userB->email)->exists());
    }

    private function userOf(Barbershop $barbershop): User
    {
        return User::factory()->create(['barbershop_id' => $barbershop->id]);
    }
}

class ScopedItem extends Model
{
    use BelongsToBarbershop;

    protected $fillable = ['barbershop_id', 'name'];
}

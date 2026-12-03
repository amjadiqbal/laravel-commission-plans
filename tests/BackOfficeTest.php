<?php

namespace AmjadIqbal\CommissionPlans\Tests;

use AmjadIqbal\CommissionPlans\Models\Distributor;
use AmjadIqbal\CommissionPlans\Models\Sale;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;

class BackOfficeTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('commission-plans.back_office.enabled', true);
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    private function seedTeam(): void
    {
        $a = Distributor::create(['name' => 'Alice', 'email' => 'alice@example.test']);
        $b = Distributor::create(['name' => 'Bob', 'email' => 'bob@example.test', 'sponsor_id' => $a->id]);
        Sale::create(['distributor_id' => $a->id, 'reference' => 'a', 'volume_cents' => 5000, 'sold_at' => '2026-11-02']);
        Sale::create(['distributor_id' => $b->id, 'reference' => 'b', 'volume_cents' => 20000, 'sold_at' => '2026-11-03']);
    }

    public function test_distributor_sees_own_downline(): void
    {
        $this->seedTeam();
        $this->actingAs(new GenericUser(['id' => 1, 'email' => 'alice@example.test']))
            ->get('/commission-plans')->assertOk()->assertSee('Alice')->assertSee('Bob');
    }

    public function test_user_without_distributor_profile_is_refused(): void
    {
        $this->seedTeam();
        $this->actingAs(new GenericUser(['id' => 9, 'email' => 'nobody@example.test']))->get('/commission-plans')->assertForbidden();
    }

    public function test_admin_pages_are_denied_without_the_gate(): void
    {
        $this->seedTeam();
        $this->actingAs(new GenericUser(['id' => 1, 'email' => 'alice@example.test']))->get('/commission-plans/admin')->assertForbidden();
    }

    public function test_admin_can_preview_and_finalize(): void
    {
        $this->seedTeam();
        Gate::define('manage-commission-plans', fn () => true);
        $u = new GenericUser(['id' => 1, 'email' => 'alice@example.test']);
        foreach (['Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery', 'Illuminate\\Foundation\\Http\\Middleware\\ValidateCsrfToken', 'Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken'] as $csrf) {
            if (class_exists($csrf)) {
                $this->withoutMiddleware($csrf);
            }
        }
        $this->actingAs($u)->post('/commission-plans/admin/preview', ['period' => '2026-11', 'plan' => 'unilevel'])
            ->assertOk()->assertSee('Dry run')->assertSee('10.00');
        $this->actingAs($u)->post('/commission-plans/admin/finalize', ['period' => '2026-11', 'plan' => 'unilevel'])->assertRedirect();
        $this->actingAs($u)->get('/commission-plans/admin/runs/1/csv')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_dry_run_keeps_the_submitted_plan_selected(): void
    {
        $this->seedTeam();
        Gate::define('manage-commission-plans', fn () => true);
        foreach (['Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery', 'Illuminate\\Foundation\\Http\\Middleware\\ValidateCsrfToken', 'Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken'] as $csrf) {
            if (class_exists($csrf)) {
                $this->withoutMiddleware($csrf);
            }
        }
        $this->actingAs(new GenericUser(['id' => 1, 'email' => 'alice@example.test']))
            ->post('/commission-plans/admin/preview', ['period' => '2026-11', 'plan' => 'binary'])
            ->assertOk()->assertSee('<option value="binary" selected>', false);
    }
}

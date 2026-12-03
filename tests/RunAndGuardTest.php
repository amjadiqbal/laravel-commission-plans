<?php

namespace AmjadIqbal\CommissionPlans\Tests;

use AmjadIqbal\CommissionPlans\Engine\PayoutEngine;
use AmjadIqbal\CommissionPlans\Models\Distributor;
use AmjadIqbal\CommissionPlans\Models\PayoutLine;
use AmjadIqbal\CommissionPlans\Models\PayoutRun;
use AmjadIqbal\CommissionPlans\Models\Sale;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use InvalidArgumentException;
use RuntimeException;

class RunAndGuardTest extends TestCase
{
    private function seedUnilevel(string $month = '2026-11', int $b = 20000): void
    {
        $a = Distributor::create(['name' => 'A', 'email' => 'a@example.test']);
        $bb = Distributor::create(['name' => '=HYPERLINK("http://x")', 'email' => '+b@example.test', 'sponsor_id' => $a->id]);
        Sale::create(['distributor_id' => $a->id, 'reference' => "A-$month", 'volume_cents' => 5000, 'sold_at' => "$month-02 12:00:00"]);
        Sale::create(['distributor_id' => $bb->id, 'reference' => "B-$month", 'volume_cents' => $b, 'sold_at' => "$month-03 12:00:00"]);
    }

    /** @rule RUN-001 */
    public function test_dry_run_persists_nothing(): void
    {
        $this->seedUnilevel();
        $report = PayoutEngine::fromConfig()->dryRun('2026-11', 'unilevel');
        $this->assertSame(1000, $report->totalCents());
        $this->assertSame(0, PayoutRun::count());
        $this->assertSame(0, PayoutLine::count());
        $this->assertSame(0, DB::table('cp_binary_carry')->count());
    }

    /** @rule RUN-002 */
    public function test_finalize_stores_once_and_blocks_a_second_payment(): void
    {
        $this->seedUnilevel();
        $engine = PayoutEngine::fromConfig();
        $run = $engine->finalize('2026-11', 'unilevel');
        $this->assertSame(1000, (int) $run->total_cents);
        $this->assertSame(1, PayoutLine::count());
        $this->assertSame(500 * 2, (int) PayoutLine::first()->amount_cents);
        $this->assertArrayHasKey('levels_bps', $run->config_snapshot);

        $this->expectException(RuntimeException::class);
        $engine->finalize('2026-11', 'unilevel');
    }

    /** @rule RUN-002 */
    public function test_a_second_finalize_leaves_the_stored_run_untouched(): void
    {
        $this->seedUnilevel();
        $engine = PayoutEngine::fromConfig();
        $engine->finalize('2026-11', 'unilevel');
        try {
            $engine->finalize('2026-11', 'unilevel');
        } catch (RuntimeException) {
        }
        $this->assertSame(1, PayoutRun::count());
        $this->assertSame(1, PayoutLine::count());
    }

    /** @rule RUN-004 */
    public function test_periods_must_be_finalized_in_order(): void
    {
        $this->seedUnilevel('2026-11');
        $engine = PayoutEngine::fromConfig();
        $engine->finalize('2026-11', 'unilevel');
        $this->expectException(RuntimeException::class);
        $engine->finalize('2026-10', 'unilevel');
    }

    /** @rule RUN-003 */
    public function test_csv_has_fixed_columns_and_neutralises_formulas(): void
    {
        $this->seedUnilevel();
        // make the formula-named distributor the payee
        $b = Distributor::where('email', '+b@example.test')->first();
        $c = Distributor::create(['name' => 'C', 'sponsor_id' => $b->id]);
        Sale::create(['distributor_id' => $b->id, 'reference' => 'B-own', 'volume_cents' => 5000, 'sold_at' => '2026-11-04 12:00:00']);
        Sale::create(['distributor_id' => $c->id, 'reference' => 'C-1', 'volume_cents' => 10000, 'sold_at' => '2026-11-05 12:00:00']);

        $csv = PayoutEngine::fromConfig()->dryRun('2026-11', 'unilevel')->toCsv();
        $rows = [str_getcsv(explode("\n", trim($csv))[0], ',', '"', '')];
        $this->assertSame(['period', 'plan', 'distributor_id', 'name', 'email', 'rule', 'basis_volume', 'rate_bps', 'amount'], $rows[0]);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+b@example.test", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertMatchesRegularExpression('/\d+\.\d{2}$/m', $csv);
    }

    /** @rule GUARD-001 */
    public function test_enrolment_and_recruitment_keys_are_rejected(): void
    {
        foreach (['enrollment_fee_bps', 'signup_bonus_cents', 'recruitment_bonus', 'referral_bps', 'fast_start_bonus', 'joining_fee', 'membership_fee'] as $key) {
            try {
                PayoutEngine::fromConfig()->plan('unilevel', ['levels_bps' => [500], 'min_personal_volume_cents' => 0, $key => 1]);
                $this->fail("$key was accepted");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('GUARD-001', $e->getMessage(), $key);
            }
        }
    }

    /** @rule GUARD-002 */
    public function test_return_and_yield_keys_are_rejected(): void
    {
        foreach (['daily_return_bps', 'roi_percent', 'guaranteed_yield', 'interest_bps', 'investment_multiplier', 'profit_share'] as $key) {
            try {
                PayoutEngine::fromConfig()->plan('binary', ['rate_bps' => 1000, 'min_personal_volume_cents' => 0, 'period_cap_cents' => null, 'carry_over' => true, $key => 1]);
                $this->fail("$key was accepted");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('GUARD-002', $e->getMessage(), $key);
            }
        }
    }

    /** @rule GUARD-001 */
    public function test_nested_rank_keys_are_scanned_too(): void
    {
        $cfg = config('commission-plans.plans.hybrid');
        $cfg['ranks'][0]['enrollment_bonus'] = 500;
        $this->expectException(InvalidArgumentException::class);
        PayoutEngine::fromConfig()->plan('hybrid', $cfg);
    }

    /** @rule GUARD-004 */
    public function test_unknown_plan_keys_and_plans_are_rejected(): void
    {
        try {
            PayoutEngine::fromConfig()->plan('unilevel', ['levels_bps' => [500], 'min_personal_volume_cents' => 0, 'mystery' => 1]);
            $this->fail('unknown key accepted');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('GUARD-004', $e->getMessage());
        }
        $this->expectException(InvalidArgumentException::class);
        PayoutEngine::fromConfig()->plan('pyramid');
    }

    /** @rule GUARD-003 */
    public function test_sales_need_reference_and_positive_volume(): void
    {
        $a = Distributor::create(['name' => 'A']);
        foreach ([['reference' => '', 'volume_cents' => 100], ['reference' => 'X', 'volume_cents' => 0], ['reference' => 'Y', 'volume_cents' => -5]] as $bad) {
            try {
                Sale::create($bad + ['distributor_id' => $a->id, 'sold_at' => now()]);
                $this->fail('bad sale accepted');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame(0, Sale::count());
    }

    /** @rule GEN-001 */
    public function test_sponsor_cycles_are_rejected(): void
    {
        $a = Distributor::create(['name' => 'A']);
        $b = Distributor::create(['name' => 'B', 'sponsor_id' => $a->id]);
        $c = Distributor::create(['name' => 'C', 'sponsor_id' => $b->id]);
        $this->expectException(InvalidArgumentException::class);
        $a->update(['sponsor_id' => $c->id]);
    }

    /** @rule GEN-001 */
    public function test_self_sponsorship_is_rejected(): void
    {
        $a = Distributor::create(['name' => 'A']);
        $this->expectException(InvalidArgumentException::class);
        $a->update(['sponsor_id' => $a->id]);
    }

    /** @rule GEN-002 */
    public function test_a_binary_slot_holds_one_distributor(): void
    {
        $a = Distributor::create(['name' => 'A']);
        Distributor::create(['name' => 'B', 'binary_parent_id' => $a->id, 'binary_leg' => 'left']);
        $this->expectException(QueryException::class);
        Distributor::create(['name' => 'C', 'binary_parent_id' => $a->id, 'binary_leg' => 'left']);
    }

    /** @rule GEN-003 */
    public function test_binary_placement_needs_parent_and_valid_leg(): void
    {
        $a = Distributor::create(['name' => 'A']);
        foreach ([['binary_parent_id' => $a->id], ['binary_leg' => 'left'], ['binary_parent_id' => $a->id, 'binary_leg' => 'middle']] as $bad) {
            try {
                Distributor::create(['name' => 'X'] + $bad);
                $this->fail('bad placement accepted');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_artisan_dry_run_and_finalize(): void
    {
        $this->seedUnilevel();
        $csv = sys_get_temp_dir().'/cp-test-'.uniqid().'.csv';
        $this->assertSame(0, Artisan::call('commissions:run', ['period' => '2026-11', 'plan' => 'unilevel', '--csv' => $csv]));
        $this->assertSame(0, PayoutRun::count());
        $this->assertFileExists($csv);
        unlink($csv);
        $this->assertSame(0, Artisan::call('commissions:run', ['period' => '2026-11', 'plan' => 'unilevel', '--finalize' => true]));
        $this->assertSame(1, PayoutRun::count());
        $this->assertSame(1, Artisan::call('commissions:run', ['period' => '2026-11', 'plan' => 'unilevel', '--finalize' => true]));
    }

    public function test_binary_carry_is_read_from_the_finalized_prior_period(): void
    {
        $a = Distributor::create(['name' => 'A']);
        $b = Distributor::create(['name' => 'B', 'binary_parent_id' => $a->id, 'binary_leg' => 'left']);
        $c = Distributor::create(['name' => 'C', 'binary_parent_id' => $a->id, 'binary_leg' => 'right']);
        Sale::create(['distributor_id' => $a->id, 'reference' => 'a1', 'volume_cents' => 5000, 'sold_at' => '2026-10-02']);
        Sale::create(['distributor_id' => $b->id, 'reference' => 'b1', 'volume_cents' => 30000, 'sold_at' => '2026-10-03']);
        Sale::create(['distributor_id' => $c->id, 'reference' => 'c1', 'volume_cents' => 20000, 'sold_at' => '2026-10-04']);
        $engine = PayoutEngine::fromConfig();
        $engine->finalize('2026-10', 'binary');

        Sale::create(['distributor_id' => $a->id, 'reference' => 'a2', 'volume_cents' => 5000, 'sold_at' => '2026-11-02']);
        Sale::create(['distributor_id' => $c->id, 'reference' => 'c2', 'volume_cents' => 10000, 'sold_at' => '2026-11-04']);
        $nov = $engine->dryRun('2026-11', 'binary');
        // carry left 10000 + 0, right 10000 -> matched 10000 -> 1000
        $this->assertSame(1000, $nov->totalCents());
    }

    public function test_demo_seed_creates_a_downline_and_refuses_to_run_twice(): void
    {
        $this->assertSame(0, Artisan::call('commissions:demo-seed', ['--month' => '2026-11']));
        $this->assertSame(10, Distributor::count());
        $this->assertGreaterThan(0, PayoutEngine::fromConfig()->dryRun('2026-11', 'unilevel')->totalCents());
        $this->assertGreaterThan(0, PayoutEngine::fromConfig()->dryRun('2026-11', 'binary')->totalCents());
        $this->assertGreaterThan(0, PayoutEngine::fromConfig()->dryRun('2026-11', 'hybrid')->totalCents());
        $this->assertSame(1, Artisan::call('commissions:demo-seed'));
    }
}

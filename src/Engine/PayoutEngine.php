<?php

namespace AmjadIqbal\CommissionPlans\Engine;

use AmjadIqbal\CommissionPlans\Data\PayoutReport;
use AmjadIqbal\CommissionPlans\Data\PeriodContext;
use AmjadIqbal\CommissionPlans\Genealogy\Genealogy;
use AmjadIqbal\CommissionPlans\Models\PayoutRun;
use AmjadIqbal\CommissionPlans\Models\Sale;
use AmjadIqbal\CommissionPlans\Plans\BinaryPlan;
use AmjadIqbal\CommissionPlans\Plans\HybridPlan;
use AmjadIqbal\CommissionPlans\Plans\Plan;
use AmjadIqbal\CommissionPlans\Plans\UnilevelPlan;
use AmjadIqbal\CommissionPlans\Support\Period;
use AmjadIqbal\CommissionPlans\Support\PlanGuard;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final class PayoutEngine
{
    public function __construct(private array $plans, private string $timezone = 'UTC') {}

    public static function fromConfig(): self
    {
        return new self((array) config('commission-plans.plans', []), (string) config('commission-plans.timezone', 'UTC'));
    }

    public function plan(string $name, ?array $override = null): Plan
    {
        $config = $override ?? ($this->plans[$name] ?? throw new InvalidArgumentException("Unknown plan [{$name}]."));
        PlanGuard::assertClean($name, $config);

        return match ($name) {
            'unilevel' => new UnilevelPlan($config),
            'binary' => new BinaryPlan($config),
            'hybrid' => new HybridPlan($config),
        };
    }

    /** RUN-001: calculates only; writes nothing. */
    public function dryRun(string $period, string $plan, ?array $configOverride = null): PayoutReport
    {
        return $this->report($period, $plan, $configOverride, true);
    }

    /** RUN-002 / RUN-004: stores the run once per period and plan. */
    public function finalize(string $period, string $plan): PayoutRun
    {
        return DB::transaction(function () use ($period, $plan) {
            if (PayoutRun::query()->where('period', $period)->where('plan', $plan)->exists()) {
                throw new RuntimeException("Period {$period} for plan {$plan} is already finalized.");
            }
            if (PayoutRun::query()->where('plan', $plan)->where('period', '>', $period)->exists()) {
                throw new RuntimeException("A later period of plan {$plan} is already finalized; periods must be finalized in order.");
            }

            $report = $this->report($period, $plan, null, false);

            $run = PayoutRun::create([
                'period' => $period,
                'plan' => $plan,
                'total_cents' => $report->totalCents(),
                'line_count' => count($report->lines),
                'config_snapshot' => $report->config,
                'finalized_at' => now(),
            ]);
            foreach ($report->lines as $l) {
                $run->lines()->create([
                    'distributor_id' => $l->distributorId, 'rule' => $l->rule,
                    'basis_volume_cents' => $l->basisVolumeCents, 'rate_bps' => $l->rateBps,
                    'amount_cents' => $l->amountCents, 'detail' => $l->detail,
                ]);
            }
            foreach ($report->carry as $id => $c) {
                DB::table('cp_binary_carry')->insert([
                    'payout_run_id' => $run->id, 'distributor_id' => $id, 'period' => $period,
                    'left_cents' => $c['left'], 'right_cents' => $c['right'],
                ]);
            }

            return $run;
        });
    }

    public function reportForRun(PayoutRun $run): PayoutReport
    {
        $lines = $run->lines()->get()->map(fn ($l) => new \AmjadIqbal\CommissionPlans\Data\Commission(
            (int) $l->distributor_id, $l->rule, (int) $l->basis_volume_cents, (int) $l->rate_bps, (int) $l->amount_cents, $l->detail ?? []
        ))->all();

        return new PayoutReport($run->period, $run->plan, $lines, [], $run->config_snapshot ?? [], false);
    }

    private function report(string $periodLabel, string $planName, ?array $override, bool $dry): PayoutReport
    {
        $period = new Period($periodLabel, $this->timezone);
        $plan = $this->plan($planName, $override);
        $config = $override ?? $this->plans[$planName];

        $volume = Sale::query()
            ->where('sold_at', '>=', $period->startUtc())
            ->where('sold_at', '<', $period->endUtc())
            ->where(fn ($q) => $q->whereNull('refunded_at')->orWhere('refunded_at', '>=', $period->endUtc()))
            ->selectRaw('distributor_id, SUM(volume_cents) as v')
            ->groupBy('distributor_id')
            ->pluck('v', 'distributor_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $context = new PeriodContext($period, Genealogy::load(), $volume, $planName === 'binary' ? $this->carryIn($periodLabel) : []);
        $result = $plan->calculate($context);

        return new PayoutReport($periodLabel, $planName, $result->lines, $result->carry, $config, $dry);
    }

    /** Carry balances from the latest finalized period before this one. */
    private function carryIn(string $period): array
    {
        $rows = DB::table('cp_binary_carry as c')
            ->where('c.period', '<', $period)
            ->whereRaw('c.period = (select max(c2.period) from cp_binary_carry c2 where c2.distributor_id = c.distributor_id and c2.period < ?)', [$period])
            ->get(['c.distributor_id', 'c.left_cents', 'c.right_cents']);

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->distributor_id] = ['left' => (int) $r->left_cents, 'right' => (int) $r->right_cents];
        }

        return $out;
    }
}

<?php

namespace AmjadIqbal\CommissionPlans\Plans;

use AmjadIqbal\CommissionPlans\Data\Commission;
use AmjadIqbal\CommissionPlans\Data\PeriodContext;
use AmjadIqbal\CommissionPlans\Data\PlanResult;

/** Binary tree: rate on matched weaker-leg volume, optional carry-over and per-period cap. */
final class BinaryPlan implements Plan
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'binary';
    }

    public function calculate(PeriodContext $c): PlanResult
    {
        $rate = (int) $this->config['rate_bps'];
        $min = (int) $this->config['min_personal_volume_cents'];
        $cap = $this->config['period_cap_cents'] ?? null;
        $carryOver = (bool) ($this->config['carry_over'] ?? true);

        // New volume per leg this period: ancestors only, never the seller (BIN-005, BIN-006).
        $legs = [];
        foreach ($c->personalVolume as $seller => $pv) {
            if ($pv <= 0) {
                continue;
            }
            foreach ($c->genealogy->binaryAncestors($seller) as [$ancestor, $leg]) {
                $legs[$ancestor][$leg] = ($legs[$ancestor][$leg] ?? 0) + $pv;
            }
        }

        $ids = array_unique(array_merge(array_keys($legs), array_keys($c->carryIn)));
        sort($ids);

        $lines = [];
        $carry = [];
        foreach ($ids as $id) {
            $left = ($c->carryIn[$id]['left'] ?? 0) + ($legs[$id]['left'] ?? 0);
            $right = ($c->carryIn[$id]['right'] ?? 0) + ($legs[$id]['right'] ?? 0);

            if ($c->personal($id) < $min) {
                $carry[$id] = ['left' => $left, 'right' => $right]; // BIN-004: nothing paid, nothing lost
                continue;
            }

            $matched = min($left, $right);
            $amount = Commission::amount($matched, $rate);
            if ($cap !== null && $amount > (int) $cap) {
                $amount = (int) $cap; // BIN-003
            }
            if ($amount > 0) {
                $lines[] = new Commission($id, 'binary.matched', $matched, $rate, $amount, [
                    'left' => $left, 'right' => $right, 'capped' => $cap !== null && Commission::amount($matched, $rate) > (int) $cap,
                ]);
            }

            $carry[$id] = $carryOver
                ? ['left' => $left - $matched, 'right' => $right - $matched]
                : ['left' => 0, 'right' => 0]; // BIN-007
        }

        return new PlanResult($lines, $carry);
    }
}

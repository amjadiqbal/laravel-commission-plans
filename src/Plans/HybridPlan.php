<?php

namespace AmjadIqbal\CommissionPlans\Plans;

use AmjadIqbal\CommissionPlans\Data\Commission;
use AmjadIqbal\CommissionPlans\Data\PeriodContext;
use AmjadIqbal\CommissionPlans\Data\PlanResult;

/** Unilevel commission plus a rank bonus on group volume. */
final class HybridPlan implements Plan
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'hybrid';
    }

    public function calculate(PeriodContext $c): PlanResult
    {
        $lines = (new UnilevelPlan($this->config['unilevel']))->calculate($c)->lines;

        // Group volume: own retail volume of everyone in the sponsor downline, any depth.
        $group = [];
        foreach ($c->personalVolume as $seller => $pv) {
            if ($pv <= 0) {
                continue;
            }
            foreach ($c->genealogy->sponsorChain($seller) as $ancestor) {
                $group[$ancestor] = ($group[$ancestor] ?? 0) + $pv;
            }
        }

        $ranks = $this->config['ranks'] ?? [];
        ksort($group);
        foreach ($group as $id => $gv) {
            $best = null;
            foreach ($ranks as $rank) { // HYB-002: highest satisfied tier wins, whatever the list order
                if ($c->personal($id) >= (int) $rank['min_personal_volume_cents'] && $gv >= (int) $rank['min_group_volume_cents']) {
                    if ($best === null || (int) $rank['min_group_volume_cents'] > (int) $best['min_group_volume_cents']) {
                        $best = $rank;
                    }
                }
            }
            if ($best === null) {
                continue; // HYB-004
            }
            $amount = Commission::amount($gv, (int) $best['bonus_bps']);
            if ($amount > 0) {
                $lines[] = new Commission($id, 'hybrid.rank_bonus', $gv, (int) $best['bonus_bps'], $amount, ['rank' => $best['name']]);
            }
        }

        return new PlanResult($lines);
    }
}

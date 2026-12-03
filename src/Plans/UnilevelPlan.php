<?php

namespace AmjadIqbal\CommissionPlans\Plans;

use AmjadIqbal\CommissionPlans\Data\Commission;
use AmjadIqbal\CommissionPlans\Data\PeriodContext;
use AmjadIqbal\CommissionPlans\Data\PlanResult;

/** Sponsor tree, per-level percentages of downline retail volume, no compression. */
final class UnilevelPlan implements Plan
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'unilevel';
    }

    public function calculate(PeriodContext $c): PlanResult
    {
        $levels = array_values($this->config['levels_bps']);
        $min = (int) $this->config['min_personal_volume_cents'];

        // payee => level => volume
        $volume = [];
        foreach ($c->personalVolume as $seller => $pv) {
            if ($pv <= 0) {
                continue;
            }
            foreach ($c->genealogy->sponsorChain($seller, count($levels)) as $i => $payee) {
                $volume[$payee][$i + 1] = ($volume[$payee][$i + 1] ?? 0) + $pv;
            }
        }

        ksort($volume);
        $lines = [];
        foreach ($volume as $payee => $byLevel) {
            if ($c->personal($payee) < $min) {
                continue; // UNI-003
            }
            ksort($byLevel);
            foreach ($byLevel as $level => $vol) {
                $bps = (int) $levels[$level - 1];
                $amount = Commission::amount($vol, $bps);
                if ($amount > 0) {
                    $lines[] = new Commission($payee, "unilevel.level.{$level}", $vol, $bps, $amount, ['level' => $level]);
                }
            }
        }

        return new PlanResult($lines);
    }
}

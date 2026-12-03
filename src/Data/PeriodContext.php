<?php

namespace AmjadIqbal\CommissionPlans\Data;

use AmjadIqbal\CommissionPlans\Genealogy\Genealogy;
use AmjadIqbal\CommissionPlans\Support\Period;

final class PeriodContext
{
    /**
     * @param  array<int,int>  $personalVolume  distributor id => retail volume (cents) in the period
     * @param  array<int, array{left:int,right:int}>  $carryIn  binary balances from the last finalized period
     */
    public function __construct(
        public readonly Period $period,
        public readonly Genealogy $genealogy,
        public readonly array $personalVolume,
        public readonly array $carryIn = [],
    ) {}

    public function personal(int $id): int
    {
        return $this->personalVolume[$id] ?? 0;
    }
}

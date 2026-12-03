<?php

namespace AmjadIqbal\CommissionPlans\Data;

final class PlanResult
{
    /**
     * @param  Commission[]  $lines
     * @param  array<int, array{left:int,right:int}>  $carry  binary carry balances after this period
     */
    public function __construct(public readonly array $lines, public readonly array $carry = []) {}
}

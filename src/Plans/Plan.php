<?php

namespace AmjadIqbal\CommissionPlans\Plans;

use AmjadIqbal\CommissionPlans\Data\PeriodContext;
use AmjadIqbal\CommissionPlans\Data\PlanResult;

interface Plan
{
    public function name(): string;

    public function calculate(PeriodContext $context): PlanResult;
}

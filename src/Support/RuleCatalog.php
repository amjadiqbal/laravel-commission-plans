<?php

namespace AmjadIqbal\CommissionPlans\Support;

/** Every rule the engine implements. Each id must be exercised by at least one test (RuleCoverageTest). */
final class RuleCatalog
{
    public const RULES = [
        'UNI-001' => 'Unilevel pays the configured percentage of downline retail volume at each level',
        'UNI-002' => 'Levels beyond the configured depth are not paid',
        'UNI-003' => 'A sponsor below the minimum personal volume earns nothing (no compression)',
        'UNI-004' => 'Refunded sales are excluded',
        'UNI-005' => 'Sales outside the period are excluded',
        'UNI-006' => 'Amounts are floored to whole cents once per payee and level',
        'BIN-001' => 'Binary pays the rate on the matched volume of the weaker leg',
        'BIN-002' => 'Unmatched volume carries over to the next period',
        'BIN-003' => 'Binary payout is capped per period',
        'BIN-004' => 'A distributor below the minimum personal volume earns nothing and keeps their volume',
        'BIN-005' => 'A leg counts the retail volume of its whole subtree, at any depth',
        'BIN-006' => 'A distributor\'s own sales never count in their own legs',
        'BIN-007' => 'With carry_over off, unmatched volume is discarded',
        'HYB-001' => 'Hybrid pays both unilevel commission and the rank bonus',
        'HYB-002' => 'The highest rank whose personal and group thresholds are both met wins',
        'HYB-003' => 'Rank bonus is the rank rate on the member\'s group volume',
        'HYB-004' => 'No rank reached, no rank bonus',
        'RUN-001' => 'A dry run persists nothing',
        'RUN-002' => 'Finalizing stores the lines once; the same period and plan cannot be paid twice',
        'RUN-003' => 'CSV export has fixed columns and neutralises spreadsheet formulas',
        'RUN-004' => 'A period cannot be finalized before an already finalized later period',
        'GUARD-001' => 'Plan keys that pay on enrolment, recruitment or sign-up are rejected',
        'GUARD-002' => 'Plan keys that promise investment returns or daily yield are rejected',
        'GUARD-003' => 'Sales need an order reference and a positive volume',
        'GUARD-004' => 'Unknown plan keys are rejected',
        'GEN-001' => 'The sponsor tree cannot contain a cycle',
        'GEN-002' => 'A binary slot holds one distributor',
        'GEN-003' => 'Binary placement needs a parent and a valid leg together',
    ];
}

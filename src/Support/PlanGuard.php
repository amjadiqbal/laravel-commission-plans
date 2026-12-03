<?php

namespace AmjadIqbal\CommissionPlans\Support;

use InvalidArgumentException;

/**
 * Hard rule of this package: commissions come only from retail sales volume.
 * No payout on enrolment, recruitment or sign-up, and no investment-return
 * or daily-yield features. Plans that try are refused before any calculation.
 */
final class PlanGuard
{
    private const RECRUITMENT = '/enrol|enroll|sign[_-]?up|joining|registration|recruit|referral|fast[_-]?start|entry[_-]?fee|buy[_-]?in|membership|starter[_-]?(pack|fee)|sponsor[_-]?bonus|headcount/i';

    private const RETURNS = '/\broi\b|(^|[_-])roi($|[_-])|daily|interest|yield|guarantee|return|profit[_-]?share|doubl|investment|deposit/i';

    private const PLAN_KEYS = [
        'unilevel' => ['levels_bps', 'min_personal_volume_cents'],
        'binary' => ['rate_bps', 'min_personal_volume_cents', 'period_cap_cents', 'carry_over'],
        'hybrid' => ['unilevel', 'ranks'],
    ];

    private const RANK_KEYS = ['name', 'min_personal_volume_cents', 'min_group_volume_cents', 'bonus_bps'];

    public static function assertClean(string $plan, array $config): void
    {
        self::scanKeys($config);

        $allowed = self::PLAN_KEYS[$plan] ?? throw new InvalidArgumentException("Unknown plan [{$plan}].");
        self::assertKeys($config, $allowed, $plan);

        if ($plan === 'hybrid') {
            self::assertKeys($config['unilevel'] ?? [], self::PLAN_KEYS['unilevel'], 'hybrid.unilevel');
            foreach ($config['ranks'] ?? [] as $i => $rank) {
                self::assertKeys($rank, self::RANK_KEYS, "hybrid.ranks.{$i}");
            }
        }
    }

    private static function assertKeys(array $config, array $allowed, string $where): void
    {
        foreach (array_keys($config) as $key) {
            if (! in_array($key, $allowed, true)) {
                throw new InvalidArgumentException("Unknown plan key [{$key}] in [{$where}] (GUARD-004).");
            }
        }
    }

    private static function scanKeys(array $config): void
    {
        foreach ($config as $key => $value) {
            if (is_string($key)) {
                if (preg_match(self::RECRUITMENT, $key)) {
                    throw new InvalidArgumentException("Plan key [{$key}] would pay on enrolment or recruitment, which this package never does (GUARD-001).");
                }
                if (preg_match(self::RETURNS, $key)) {
                    throw new InvalidArgumentException("Plan key [{$key}] looks like an investment return or daily yield, which this package never does (GUARD-002).");
                }
            }
            if (is_array($value)) {
                self::scanKeys($value);
            }
        }
    }
}

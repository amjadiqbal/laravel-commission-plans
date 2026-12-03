<?php

namespace AmjadIqbal\CommissionPlans\Data;

final class Commission
{
    public function __construct(
        public readonly int $distributorId,
        public readonly string $rule,
        public readonly int $basisVolumeCents,
        public readonly int $rateBps,
        public readonly int $amountCents,
        public readonly array $detail = [],
    ) {}

    /** Floor(volume * bps / 10000), integer maths only. */
    public static function amount(int $volumeCents, int $bps): int
    {
        return intdiv($volumeCents * $bps, 10000);
    }
}

<?php

namespace AmjadIqbal\CommissionPlans\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** A calendar month, "YYYY-MM", interpreted in the configured timezone. */
final class Period
{
    public readonly CarbonImmutable $start;

    public readonly CarbonImmutable $end;

    public function __construct(public readonly string $label, string $timezone = 'UTC')
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $label)) {
            throw new InvalidArgumentException("Period must look like YYYY-MM, got [{$label}].");
        }
        $this->start = CarbonImmutable::createFromFormat('!Y-m', $label, $timezone)->startOfMonth();
        $this->end = $this->start->addMonth();
    }

    public function startUtc(): CarbonImmutable
    {
        return $this->start->utc();
    }

    public function endUtc(): CarbonImmutable
    {
        return $this->end->utc();
    }
}

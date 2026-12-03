<?php

namespace AmjadIqbal\CommissionPlans\Data;

use AmjadIqbal\CommissionPlans\Models\Distributor;

final class PayoutReport
{
    /**
     * @param  Commission[]  $lines
     * @param  array<int, array{left:int,right:int}>  $carry
     */
    public function __construct(
        public readonly string $period,
        public readonly string $plan,
        public readonly array $lines,
        public readonly array $carry,
        public readonly array $config,
        public readonly bool $dryRun = true,
    ) {}

    public function totalCents(): int
    {
        return array_sum(array_map(fn (Commission $l) => $l->amountCents, $this->lines));
    }

    /** @return array<int,int> distributor id => cents */
    public function byDistributor(): array
    {
        $out = [];
        foreach ($this->lines as $l) {
            $out[$l->distributorId] = ($out[$l->distributorId] ?? 0) + $l->amountCents;
        }
        ksort($out);

        return $out;
    }

    /** @return array<string,int> rule => cents */
    public function byRule(): array
    {
        $out = [];
        foreach ($this->lines as $l) {
            $out[$l->rule] = ($out[$l->rule] ?? 0) + $l->amountCents;
        }
        ksort($out);

        return $out;
    }

    public static function money(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /** RUN-003: fixed columns; text cells that could run as spreadsheet formulas are neutralised. */
    public function toCsv(): string
    {
        $names = Distributor::query()->whereIn('id', array_keys($this->byDistributor()))->get(['id', 'name', 'email'])->keyBy('id');
        $fh = fopen('php://temp', 'w+');
        fputcsv($fh, ['period', 'plan', 'distributor_id', 'name', 'email', 'rule', 'basis_volume', 'rate_bps', 'amount'], ',', '"', '');
        foreach ($this->lines as $l) {
            $d = $names[$l->distributorId] ?? null;
            fputcsv($fh, [
                $this->period, $this->plan, $l->distributorId,
                self::safe($d?->name ?? ''), self::safe($d?->email ?? ''),
                $l->rule, self::money($l->basisVolumeCents), $l->rateBps, self::money($l->amountCents),
            ], ',', '"', '');
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    private static function safe(string $v): string
    {
        return $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'".$v : $v;
    }
}

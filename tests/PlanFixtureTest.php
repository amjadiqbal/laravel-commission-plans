<?php

namespace AmjadIqbal\CommissionPlans\Tests;

use AmjadIqbal\CommissionPlans\Engine\PayoutEngine;
use PHPUnit\Framework\Attributes\DataProvider;

/** One fixture per rule: tests/fixtures/*.json. Each declares its rule id, inputs and the exact expected lines. */
class PlanFixtureTest extends TestCase
{
    public static function fixtures(): iterable
    {
        foreach (glob(__DIR__.'/fixtures/*.json') as $file) {
            $f = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            yield basename($file, '.json') => [$f];
        }
    }

    #[DataProvider('fixtures')]
    public function test_fixture(array $f): void
    {
        $ids = FixtureLoader::load($f);
        $plans = config('commission-plans.plans');
        $override = $f['config'] ?? null;
        $engine = PayoutEngine::fromConfig();
        $report = $engine->dryRun($f['period'], $f['plan'], $override ? array_replace_recursive($plans[$f['plan']], $override) : null);

        $got = [];
        foreach ($report->lines as $l) {
            $got[array_search($l->distributorId, $ids, true).'|'.$l->rule] = $l->amountCents;
        }
        $want = [];
        foreach ($f['expect'] as $e) {
            $want[$e['to'].'|'.$e['rule']] = $e['cents'];
        }
        ksort($got);
        ksort($want);
        $this->assertSame($want, $got, $f['rule'].': '.$f['title']);
        $this->assertSame(array_sum($want), $report->totalCents());

        if (isset($f['expect_carry'])) {
            $carry = [];
            foreach ($report->carry as $id => $c) {
                $carry[array_search($id, $ids, true)] = $c;
            }
            foreach ($f['expect_carry'] as $key => $c) {
                $this->assertSame($c, $carry[$key], $f['rule'].' carry for '.$key);
            }
        }
    }
}

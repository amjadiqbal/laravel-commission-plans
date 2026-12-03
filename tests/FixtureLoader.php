<?php

namespace AmjadIqbal\CommissionPlans\Tests;

use AmjadIqbal\CommissionPlans\Models\Distributor;
use AmjadIqbal\CommissionPlans\Models\Sale;
use Illuminate\Support\Facades\DB;

/** Loads a JSON fixture (keys instead of ids) into the database. Returns key => id. */
final class FixtureLoader
{
    public static function load(array $f): array
    {
        $ids = [];
        foreach ($f['distributors'] as $d) {
            $row = Distributor::create([
                'name' => $d['name'] ?? strtoupper($d['key']),
                'email' => $d['email'] ?? $d['key'].'@example.test',
                'sponsor_id' => isset($d['sponsor']) ? $ids[$d['sponsor']] : null,
                'binary_parent_id' => isset($d['parent']) ? $ids[$d['parent']] : null,
                'binary_leg' => $d['leg'] ?? null,
            ]);
            $ids[$d['key']] = $row->id;
        }
        foreach ($f['sales'] ?? [] as $i => $s) {
            Sale::create([
                'distributor_id' => $ids[$s['by']],
                'reference' => ($f['rule'] ?? 'X').'-'.$i,
                'volume_cents' => $s['cents'],
                'sold_at' => $s['at'].' 12:00:00',
                'refunded_at' => isset($s['refunded']) ? $s['refunded'].' 12:00:00' : null,
            ]);
        }
        foreach ($f['carry'] ?? [] as $key => $c) {
            $runId = DB::table('cp_payout_runs')->insertGetId([
                'period' => $f['carry_period'] ?? '2026-10', 'plan' => 'binary', 'total_cents' => 0, 'line_count' => 0,
                'config_snapshot' => '{}', 'finalized_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('cp_binary_carry')->insert([
                'payout_run_id' => $runId, 'distributor_id' => $ids[$key], 'period' => $f['carry_period'] ?? '2026-10',
                'left_cents' => $c['left'], 'right_cents' => $c['right'],
            ]);
        }

        return $ids;
    }
}

<?php

namespace AmjadIqbal\CommissionPlans\Console;

use AmjadIqbal\CommissionPlans\Models\Distributor;
use AmjadIqbal\CommissionPlans\Models\Sale;
use Illuminate\Console\Command;

class DemoSeedCommand extends Command
{
    protected $signature = 'commissions:demo-seed {--month= : YYYY-MM the demo sales fall in (default: last month)}';

    protected $description = 'Create a small demo downline with retail sales so you can try a payout run. Refuses to run if distributors exist.';

    public function handle(): int
    {
        if (Distributor::query()->exists()) {
            $this->error('Distributors already exist; refusing to add demo data.');

            return self::FAILURE;
        }
        $month = $this->option('month') ?: now()->subMonth()->format('Y-m');

        // name => [sponsor, binary parent, leg, monthly retail volume in cents]
        $people = [
            'Amelia Hart' => [null, null, null, 25000],
            'Ben Okafor' => ['Amelia Hart', 'Amelia Hart', 'left', 18000],
            'Chloe Nakamura' => ['Amelia Hart', 'Amelia Hart', 'right', 32000],
            'Daniel Reyes' => ['Ben Okafor', 'Ben Okafor', 'left', 9000],
            'Elena Petrova' => ['Ben Okafor', 'Ben Okafor', 'right', 15000],
            'Farid Haddad' => ['Chloe Nakamura', 'Chloe Nakamura', 'left', 22000],
            'Grace Mensah' => ['Chloe Nakamura', 'Chloe Nakamura', 'right', 12000],
            'Hugo Larsen' => ['Daniel Reyes', 'Daniel Reyes', 'left', 14000],
            'Isla Murphy' => ['Farid Haddad', 'Farid Haddad', 'left', 26000],
            'Jonas Weber' => ['Elena Petrova', 'Elena Petrova', 'left', 11000],
        ];

        $ids = [];
        $n = 0;
        foreach ($people as $name => [$sponsor, $parent, $leg, $volume]) {
            $d = Distributor::create([
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
                'sponsor_id' => $sponsor ? $ids[$sponsor] : null,
                'binary_parent_id' => $parent ? $ids[$parent] : null,
                'binary_leg' => $leg,
                'joined_at' => "$month-01",
            ]);
            $ids[$name] = $d->id;
            // Two retail orders each, so volume is not one lump.
            foreach ([intdiv($volume, 2), $volume - intdiv($volume, 2)] as $i => $cents) {
                Sale::create(['distributor_id' => $d->id, 'reference' => 'DEMO-'.(++$n), 'volume_cents' => $cents, 'sold_at' => sprintf('%s-%02d 12:00:00', $month, 5 + $i * 10)]);
            }
        }

        $this->info(count($people)." demo distributors and ".$n." retail sales created for {$month}.");
        $this->line("Try: php artisan commissions:run {$month} unilevel");

        return self::SUCCESS;
    }
}

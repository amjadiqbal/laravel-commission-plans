<?php

namespace AmjadIqbal\CommissionPlans\Console;

use AmjadIqbal\CommissionPlans\Data\PayoutReport;
use AmjadIqbal\CommissionPlans\Engine\PayoutEngine;
use Illuminate\Console\Command;
use Throwable;

class RunCommand extends Command
{
    protected $signature = 'commissions:run {period : YYYY-MM} {plan : unilevel|binary|hybrid} {--finalize : store the run (default is a dry run)} {--csv= : write the CSV to this path}';

    protected $description = 'Calculate a monthly commission run. Dry run unless --finalize is given.';

    public function handle(PayoutEngine $engine): int
    {
        try {
            $period = (string) $this->argument('period');
            $plan = (string) $this->argument('plan');

            if ($this->option('finalize')) {
                $run = $engine->finalize($period, $plan);
                $report = $engine->reportForRun($run);
                $this->info("Finalized run #{$run->id}: {$run->line_count} lines, total ".PayoutReport::money((int) $run->total_cents));
            } else {
                $report = $engine->dryRun($period, $plan);
                $this->warn('DRY RUN: nothing was saved.');
                $this->line("{$report->plan} {$report->period}: ".count($report->lines).' lines, total '.PayoutReport::money($report->totalCents()));
            }

            $this->table(['rule', 'total'], collect($report->byRule())->map(fn ($c, $r) => [$r, PayoutReport::money($c)])->values()->all());

            if ($path = $this->option('csv')) {
                file_put_contents($path, $report->toCsv());
                $this->line("CSV written to {$path}");
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}

<?php

namespace AmjadIqbal\CommissionPlans\Http\Controllers;

use AmjadIqbal\CommissionPlans\Engine\PayoutEngine;
use AmjadIqbal\CommissionPlans\Models\Distributor;
use AmjadIqbal\CommissionPlans\Models\PayoutRun;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Throwable;

class AdminController extends Controller
{
    private function authorizeAdmin(): void
    {
        Gate::authorize(config('commission-plans.back_office.admin_ability', 'manage-commission-plans'));
    }

    private function input(Request $r): array
    {
        return $r->validate([
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'plan' => ['required', 'in:unilevel,binary,hybrid'],
        ]);
    }

    public function index()
    {
        $this->authorizeAdmin();

        return view('commission-plans::admin.index', ['runs' => PayoutRun::query()->orderByDesc('period')->get(), 'report' => null, 'names' => []]);
    }

    public function preview(Request $request, PayoutEngine $engine)
    {
        $this->authorizeAdmin();
        $data = $this->input($request);
        try {
            $report = $engine->dryRun($data['period'], $data['plan']);
        } catch (Throwable $e) {
            return back()->withErrors(['period' => $e->getMessage()])->withInput();
        }
        $names = Distributor::query()->whereIn('id', array_keys($report->byDistributor()))->pluck('name', 'id')->all();

        return view('commission-plans::admin.index', ['runs' => PayoutRun::query()->orderByDesc('period')->get(), 'report' => $report, 'names' => $names]);
    }

    public function finalize(Request $request, PayoutEngine $engine)
    {
        $this->authorizeAdmin();
        $data = $this->input($request);
        try {
            $run = $engine->finalize($data['period'], $data['plan']);
        } catch (Throwable $e) {
            return back()->withErrors(['period' => $e->getMessage()])->withInput();
        }

        return redirect()->route('commission-plans.admin')->with('status', "Run #{$run->id} finalized.");
    }

    public function csv(PayoutRun $run, PayoutEngine $engine)
    {
        $this->authorizeAdmin();
        $csv = $engine->reportForRun($run)->toCsv();

        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => "attachment; filename=\"payout-{$run->plan}-{$run->period}.csv\""]);
    }
}

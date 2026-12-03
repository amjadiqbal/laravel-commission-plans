<?php

namespace AmjadIqbal\CommissionPlans\Http\Controllers;

use AmjadIqbal\CommissionPlans\Genealogy\Genealogy;
use AmjadIqbal\CommissionPlans\Models\Distributor;
use AmjadIqbal\CommissionPlans\Models\PayoutLine;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function show(Request $request)
    {
        $resolver = config('commission-plans.back_office.distributor_resolver');
        $me = $resolver
            ? $resolver($request->user())
            : Distributor::query()->where('email', $request->user()?->email)->first();
        abort_if($me === null, 403, 'No distributor profile for this account.');

        $levels = Genealogy::load()->downlineLevels($me->id, 5);
        $people = Distributor::query()->whereIn('id', collect($levels)->flatten())->get()->keyBy('id');
        $lines = PayoutLine::query()->where('distributor_id', $me->id)
            ->join('cp_payout_runs as r', 'r.id', '=', 'cp_payout_lines.payout_run_id')
            ->orderByDesc('r.period')->get(['r.period', 'r.plan', 'cp_payout_lines.rule', 'cp_payout_lines.amount_cents']);

        return view('commission-plans::dashboard', compact('me', 'levels', 'people', 'lines'));
    }
}

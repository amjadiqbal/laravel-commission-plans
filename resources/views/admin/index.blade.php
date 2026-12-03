@extends('commission-plans::layout')
@section('title', 'Payout runs')
@section('content')
<h1>Payout Runs</h1>
@if (session('status'))<p class="ok" role="status">{{ session('status') }}</p>@endif
@error('period')<p class="err" role="alert" id="period-error">{{ $message }}</p>@enderror
<div class="card">
  <h2>Calculate a Run</h2>
  <form method="post" action="{{ route('commission-plans.admin.preview') }}" class="row" onsubmit="this.querySelector('button').disabled=true">
    @csrf
    <div><label for="period">Period (YYYY-MM)</label><input id="period" aria-describedby="period-error" name="period" autocomplete="off" spellcheck="false" inputmode="numeric" placeholder="2026-11…" value="{{ old('period', $report?->period ?? now()->subMonth()->format('Y-m')) }}" required pattern="\d{4}-(0[1-9]|1[0-2])"></div>
    <div><label for="plan">Plan</label><select id="plan" name="plan">@foreach (['unilevel','binary','hybrid'] as $p)<option value="{{ $p }}" @selected(old('plan', $report?->plan)===$p)>{{ $p }}</option>@endforeach</select></div>
    <button type="submit">Run Dry Run</button>
  </form>
</div>
@if ($report)
<div class="card">
  <h2>Dry run: {{ $report->plan }} {{ $report->period }}</h2>
  <p class="muted">Nothing is saved until you finalize. Total {{ \AmjadIqbal\CommissionPlans\Data\PayoutReport::money($report->totalCents()) }} across {{ count($report->byDistributor()) }} distributors.</p>
  @if (! $report->lines)<p class="empty">No commissions for this period.</p>@else
  <div class="tablewrap"><table>
    <thead><tr><th>Distributor</th><th>Rule</th><th class="num">Basis</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead>
    <tbody>@foreach ($report->lines as $l)
      <tr><td>{{ $names[$l->distributorId] ?? $l->distributorId }}</td><td>{{ $l->rule }}</td><td class="num">{{ \AmjadIqbal\CommissionPlans\Data\PayoutReport::money($l->basisVolumeCents) }}</td><td class="num">{{ $l->rateBps / 100 }}%</td><td class="num">{{ \AmjadIqbal\CommissionPlans\Data\PayoutReport::money($l->amountCents) }}</td></tr>
    @endforeach</tbody>
  </table></div>
  <form method="post" action="{{ route('commission-plans.admin.finalize') }}" style="margin-top:1rem" onsubmit="if(!confirm('Finalize this run? A period and plan can only be paid once.')){return false}this.querySelector('button').disabled=true">
    @csrf <input type="hidden" name="period" autocomplete="off" spellcheck="false" inputmode="numeric" placeholder="2026-11…" value="{{ $report->period }}"><input type="hidden" name="plan" value="{{ $report->plan }}">
    <button type="submit">Finalize Run</button>
  </form>
  @endif
</div>
@endif
<div class="card">
  <h2>Finalized Runs</h2>
  @if ($runs->isEmpty())<p class="empty">No finalized runs yet.</p>@else
  <div class="tablewrap"><table>
    <thead><tr><th>Period</th><th>Plan</th><th class="num">Lines</th><th class="num">Total</th><th></th></tr></thead>
    <tbody>@foreach ($runs as $r)
      <tr><td>{{ $r->period }}</td><td>{{ $r->plan }}</td><td class="num">{{ $r->line_count }}</td><td class="num">{{ \AmjadIqbal\CommissionPlans\Data\PayoutReport::money((int) $r->total_cents) }}</td><td><a class="btn ghost" href="{{ route('commission-plans.admin.csv', $r) }}">CSV</a></td></tr>
    @endforeach</tbody>
  </table></div>@endif
</div>
@endsection

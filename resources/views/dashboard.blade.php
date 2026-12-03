@extends('commission-plans::layout')
@section('title', 'My team')
@section('content')
<h1 translate="no">{{ $me->name }}</h1>
<div class="card">
  <h2>My Downline</h2>
  @forelse ($levels as $level => $ids)
    <p class="muted" style="margin:.5rem 0 .25rem">Level {{ $level }} · {{ count($ids) }} {{ \Illuminate\Support\Str::plural('member', count($ids)) }}</p>
    <ul style="margin:0;padding-left:1.25rem">@foreach ($ids as $id)<li>{{ $people[$id]->name }}</li>@endforeach</ul>
  @empty
    <p class="empty">Nobody in your downline yet.</p>
  @endforelse
</div>
<div class="card">
  <h2>My Commissions</h2>
  @if ($lines->isEmpty())
    <p class="empty">No finalized payouts yet.</p>
  @else
  <div class="tablewrap"><table>
    <thead><tr><th>Period</th><th>Plan</th><th>Rule</th><th class="num">Amount</th></tr></thead>
    <tbody>@foreach ($lines as $l)
      <tr><td>{{ $l->period }}</td><td>{{ $l->plan }}</td><td>{{ $l->rule }}</td><td class="num">{{ \AmjadIqbal\CommissionPlans\Data\PayoutReport::money((int) $l->amount_cents) }}</td></tr>
    @endforeach</tbody>
  </table></div>
  @endif
</div>
@endsection

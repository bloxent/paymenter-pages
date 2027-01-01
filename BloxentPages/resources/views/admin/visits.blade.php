@include('bxpages::admin.look')
@php $top = max(1, ...array_values($days)); @endphp
<div class="bxa">
    <div><div class="bxa-bars" role="img" aria-label="Visits on each of the last 30 days: {{ array_sum($days) }} together">@foreach ($days as $day => $many) <i @class(['is-none' => ! $many]) style="height: {{ $many / $top * 100 }}%" title="{{ $day }}: {{ $many }}"></i> @endforeach</div>
    <div class="bxa-row" style="justify-content: space-between"><p>{{ array_key_first($days) }}</p><p>{{ array_sum($days) }} in 30 days</p><p>{{ array_key_last($days) }}</p></div></div>
    @if ($sources) <table><thead><tr><th>From</th><th>Visits</th></tr></thead><tbody>@foreach ($sources as $source => $many) <tr><td>{{ $source === '' ? 'Typed, scanned or not said' : $source }}</td><td>{{ $many }}</td></tr> @endforeach</tbody></table> @endif
    <p>Counted by day and site, nothing about people. Programs that only check the link are left out.</p>
</div>

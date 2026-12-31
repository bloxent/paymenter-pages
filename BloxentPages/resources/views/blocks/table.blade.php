<section class="bx-stack">
    @if (filled($d['title'] ?? null)) <h2 class="bxp-name">{{ $d['title'] }}</h2> @endif
    @php $rows = \Paymenter\Extensions\Others\BloxentPages\Parts::rows($d['rows'] ?? ''); $head = array_shift($rows) ?? []; @endphp
    <div class="bx-box bx-wide" tabindex="0"><table><thead><tr>@foreach ($head as $cell) <th scope="col">{{ $cell }}</th> @endforeach</tr></thead><tbody>@foreach ($rows as $row) <tr>@foreach ($head as $i => $x) <td>{{ $row[$i] ?? '' }}</td> @endforeach</tr> @endforeach</tbody></table></div>
</section>

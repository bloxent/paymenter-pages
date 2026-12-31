<section class="bx-stack">
    @if (filled($d['title'] ?? null)) <h2 class="bxp-name">{{ $d['title'] }}</h2> @endif
    <dl class="bx-box bxp-facts">@foreach ($d['items'] ?? [] as $one) <div><dt class="bx-quiet">{{ $one['title'] ?? '' }}</dt><dd>{{ $one['value'] ?? '' }}</dd></div> @endforeach</dl>
</section>

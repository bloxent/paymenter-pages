@use('Illuminate\Support\Facades\Storage')
<section class="bx-stack">
    @if (filled($d['title'] ?? null)) <h2 class="bxp-name">{{ $d['title'] }}</h2> @endif
    <div class="bx-grid">@foreach ($d['pictures'] ?? [] as $one) <a href="{{ Storage::disk('public')->url($one) }}" target="_blank" rel="noopener"><img class="bx-picture" src="{{ Storage::disk('public')->url($one) }}" alt="{{ ($d['title'] ?? '').' '.$loop->iteration }}" loading="lazy"></a> @endforeach</div>
</section>

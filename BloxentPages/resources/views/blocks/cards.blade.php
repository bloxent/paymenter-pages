@use('Illuminate\Support\Facades\Storage')
@use('Paymenter\Extensions\Others\BloxentPages\Models\Link')
<section class="bx-stack">
    @if (filled($d['title'] ?? null)) <h2 class="bxp-name">{{ $d['title'] }}</h2> @endif
    <div class="bx-grid">
        @foreach ($d['items'] ?? [] as $one)
            @php $to = Link::safe($one['url'] ?? null); @endphp
            <{{ $to ? 'a' : 'div' }} class="bx-box bxp-card" @if ($to) href="{{ $to }}" @endif>
                @if (filled($one['picture'] ?? null)) <img class="bx-picture" src="{{ Storage::disk('public')->url($one['picture']) }}" alt="" loading="lazy"> @endif
                <h3 class="bx-head">{{ $one['title'] ?? '' }}</h3>
                @if (filled($one['text'] ?? null)) <p class="bx-quiet">{{ $one['text'] }}</p> @endif
            </{{ $to ? 'a' : 'div' }}>
        @endforeach
    </div>
</section>

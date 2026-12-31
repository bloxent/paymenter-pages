@php $sold = \Paymenter\Extensions\Others\BloxentPages\Parts::products($d); @endphp
@if ($sold->isNotEmpty())
<section class="bx-stack">
    @if (filled($d['title'] ?? null)) <h2 class="bxp-name">{{ $d['title'] }}</h2> @endif
    <div class="bx-grid">
        @foreach ($sold as $one)
            <a class="bx-box bxp-card" href="{{ route('products.show', [$one->category, $one->slug]) }}" wire:navigate>
                @if ($one->image) <img class="bx-picture" src="{{ \Illuminate\Support\Facades\Storage::url($one->image) }}" alt="" loading="lazy"> @endif
                <h3 class="bx-head">{{ $one->name }}</h3>
                @if (filled($one->description)) <p class="bx-quiet">{{ \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags(str_replace('<', ' <', $one->description)))), 140) }}</p> @endif
                <p class="bxp-price">{{ $one->stock === 0 ? __('bxpages::t.gone') : $one->price() }}</p>
            </a>
        @endforeach
    </div>
</section>
@endif

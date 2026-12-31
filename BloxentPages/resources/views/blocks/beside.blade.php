@use('Illuminate\Support\Facades\Storage')
<section class="bxp-side {{ ($d['turned'] ?? false) ? 'is-turned' : '' }}">
    @if (filled($d['picture'] ?? null)) <img class="bx-picture" src="{{ Storage::disk('public')->url($d['picture']) }}" alt="{{ $d['alt'] ?? '' }}" loading="lazy"> @endif
    <div class="bx-stack">
        <h2 class="bxp-name">{{ $d['title'] ?? '' }}</h2>
        <div class="bx-prose">{!! \Paymenter\Extensions\Others\BloxentPages\Parts::html($d['text'] ?? '') !!}</div>
        @include('bxpages::button', ['label' => $d['button'] ?? null, 'url' => $d['url'] ?? null, 'first' => false])
    </div>
</section>
